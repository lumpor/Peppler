<?php

namespace App\Services\Punchout;

use App\Models\Merchant;
use DOMDocument;
use DOMElement;
use RuntimeException;

/**
 * Builds and parses cXML PunchOut messages (Ariba / Coupa / Jaggaer et al.).
 *
 * Structure is taken from the official cXML DTD (http://xml.cxml.org), not from
 * memory. The relevant content models the builders below honour:
 *
 *   <!ELEMENT PunchOutOrderMessage (BuyerCookie, PunchOutOrderMessageHeader, ItemIn*)>
 *   <!ELEMENT PunchOutOrderMessageHeader (SourcingStatus?, Total, ShipTo?, Shipping?, Tax?, SupplierOrderInfo?)>
 *   <!ATTLIST PunchOutOrderMessageHeader operationAllowed (create|inspect|edit) #REQUIRED>
 *   <!ELEMENT ItemIn (ItemID, Path?, ItemDetail, ...)>  @quantity #REQUIRED
 *   <!ELEMENT ItemID (SupplierPartID, SupplierPartAuxiliaryID?, BuyerPartID?, IdReference*)>
 *   <!ELEMENT ItemDetail (UnitPrice, Description+, OverallLimit?, ExpectedLimit?,
 *                         UnitOfMeasure, PriceBasisQuantity?, Classification+,
 *                         ManufacturerPartID?, ManufacturerName?, URL?, LeadTime?, ..., Extrinsic*)>
 *   <!ELEMENT Money (#PCDATA)>  @currency #REQUIRED
 *   <!ELEMENT Description (#PCDATA | ShortName)*>  @xml:lang #REQUIRED
 *   <!ELEMENT Classification (#PCDATA)>  @domain #REQUIRED
 *   <!ELEMENT Credential (Identity, (SharedSecret)?)>  @domain #REQUIRED
 *
 * The unlike-OCI/PEPPOL transport bits: the setup request/response are XML
 * documents (no redirect), and the finished cart is posted back to the
 * BrowserFormPost URL in a hidden form field named "cXML-urlencoded".
 */
class CxmlFormatter
{
    /** DTD pinned in the DOCTYPE of documents we emit. */
    public const DTD = 'http://xml.cxml.org/schemas/cXML/1.2.040/cXML.dtd';

    /** The hidden form-field name the browser uses to post the cart back. */
    public const POST_FIELD = 'cXML-urlencoded';

    // ---------------------------------------------------------------------
    // Parsing (inbound PunchOutSetupRequest)
    // ---------------------------------------------------------------------

    /**
     * Parse an inbound PunchOutSetupRequest into a normalised array:
     *   operation, buyer_cookie, return_url, credentials{from,to,sender}, extrinsics{}.
     *
     * @return array<string,mixed>
     */
    public function parseSetupRequest(string $xml): array
    {
        $previous = libxml_use_internal_errors(true);
        $sxml = simplexml_load_string($xml);
        libxml_use_internal_errors($previous);

        if ($sxml === false) {
            throw new RuntimeException('Malformed cXML PunchOutSetupRequest.');
        }

        $setup = $sxml->Request->PunchOutSetupRequest;
        if (! $setup) {
            throw new RuntimeException('Not a PunchOutSetupRequest.');
        }

        return [
            'operation'    => (string) $setup['operation'] ?: 'create',
            'buyer_cookie' => (string) $setup->BuyerCookie,
            'return_url'   => (string) $setup->BrowserFormPost->URL,
            'credentials'  => [
                'from'   => $this->readCredential($sxml->Header->From->Credential),
                'to'     => $this->readCredential($sxml->Header->To->Credential),
                'sender' => $this->readCredential($sxml->Header->Sender->Credential),
            ],
            'extrinsics'   => $this->readExtrinsics($setup),
        ];
    }

    /**
     * Validate the SharedSecret on the inbound request against the merchant's
     * configured secret. Returns true when no secret is configured (open).
     */
    public function authenticate(Merchant $merchant, array $parsed): bool
    {
        if (empty($merchant->cxml_shared_secret)) {
            return true;
        }

        return hash_equals($merchant->cxml_shared_secret, (string) ($parsed['credentials']['sender']['shared_secret'] ?? ''));
    }

    // ---------------------------------------------------------------------
    // Building (outbound)
    // ---------------------------------------------------------------------

    /** A PunchOutSetupResponse carrying the StartPage URL (no Header per spec). */
    public function setupResponse(string $startPageUrl, int $code = 200, string $text = 'OK'): string
    {
        [$dom, $cxml] = $this->newDocument();

        $response = $dom->createElement('Response');
        $response->appendChild($this->status($dom, $code, $text));

        $setupResponse = $dom->createElement('PunchOutSetupResponse');
        $startPage = $dom->createElement('StartPage');
        $startPage->appendChild($this->el($dom, 'URL', $startPageUrl));
        $setupResponse->appendChild($startPage);
        $response->appendChild($setupResponse);

        $cxml->appendChild($response);

        return $dom->saveXML();
    }

    /** A bare cXML <Response> carrying just a Status (used for auth failures). */
    public function statusResponse(int $code, string $text): string
    {
        [$dom, $cxml] = $this->newDocument();
        $response = $dom->createElement('Response');
        $response->appendChild($this->status($dom, $code, $text));
        $cxml->appendChild($response);

        return $dom->saveXML();
    }

    /**
     * Build the PunchOutOrderMessage returned to the procurement system.
     *
     * @param  array<string,array<string,string>>  $credentials  from/to/sender
     * @param  array<int,array<string,mixed>>       $lines
     */
    public function orderMessage(array $credentials, ?string $buyerCookie, array $lines, string $currency, string $operation = 'create'): string
    {
        [$dom, $cxml] = $this->newDocument();
        $cxml->appendChild($this->header($dom, $credentials));

        $message = $dom->createElement('Message');
        $pom = $dom->createElement('PunchOutOrderMessage');
        $pom->appendChild($this->el($dom, 'BuyerCookie', (string) $buyerCookie));

        // Header with the running Total.
        $total = 0.0;
        foreach ($lines as $line) {
            $total += (float) ($line['unit_price'] ?? 0) * (int) ($line['quantity'] ?? 1);
        }
        $pomHeader = $dom->createElement('PunchOutOrderMessageHeader');
        $pomHeader->setAttribute('operationAllowed', $operation);
        $pomHeader->appendChild($this->money($dom, 'Total', $total, $currency));
        $pom->appendChild($pomHeader);

        foreach (array_values($lines) as $line) {
            $pom->appendChild($this->itemIn($dom, $line, $currency));
        }

        $message->appendChild($pom);
        $cxml->appendChild($message);

        return $dom->saveXML();
    }

    // ---------------------------------------------------------------------
    // Builders for sub-trees
    // ---------------------------------------------------------------------

    private function header(DOMDocument $dom, array $credentials): DOMElement
    {
        $header = $dom->createElement('Header');
        foreach (['From', 'To', 'Sender'] as $role) {
            $cred = $credentials[strtolower($role)] ?? [];
            $roleEl = $dom->createElement($role);
            $credEl = $dom->createElement('Credential');
            $credEl->setAttribute('domain', $cred['domain'] ?? 'DUNS');
            $credEl->appendChild($this->el($dom, 'Identity', (string) ($cred['identity'] ?? '')));
            $roleEl->appendChild($credEl);
            // The order message travels through the browser, so we deliberately
            // omit SharedSecret here.
            if ($role === 'Sender') {
                $roleEl->appendChild($this->el($dom, 'UserAgent', 'PunchoutFrog'));
            }
            $header->appendChild($roleEl);
        }

        return $header;
    }

    private function itemIn(DOMDocument $dom, array $line, string $currency): DOMElement
    {
        $item = $dom->createElement('ItemIn');
        $item->setAttribute('quantity', (string) (int) ($line['quantity'] ?? 1));

        // ItemID (SupplierPartID, SupplierPartAuxiliaryID?)
        $itemId = $dom->createElement('ItemID');
        $itemId->appendChild($this->el($dom, 'SupplierPartID', (string) ($line['item_number'] ?? '')));
        if (! empty($line['supplier_aux_id'])) {
            $itemId->appendChild($this->el($dom, 'SupplierPartAuxiliaryID', (string) $line['supplier_aux_id']));
        }
        $item->appendChild($itemId);

        // ItemDetail — order is fixed by the DTD.
        $detail = $dom->createElement('ItemDetail');
        $detail->appendChild($this->money($dom, 'UnitPrice', (float) ($line['unit_price'] ?? 0), $currency));

        $description = $this->el($dom, 'Description', (string) ($line['description'] ?? ''));
        $description->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:lang', $line['lang'] ?? 'en');
        $detail->appendChild($description);

        $detail->appendChild($this->el($dom, 'UnitOfMeasure', $line['unit'] ?? 'EA'));

        // Classification is required (1+). Default to a UNSPSC value.
        $classification = $this->el($dom, 'Classification', (string) ($line['unspsc'] ?? '00000000'));
        $classification->setAttribute('domain', $line['classification_domain'] ?? 'UNSPSC');
        $detail->appendChild($classification);

        if (! empty($line['manufacturer_part_id'])) {
            $detail->appendChild($this->el($dom, 'ManufacturerPartID', (string) $line['manufacturer_part_id']));
        }
        if (! empty($line['manufacturer_name'])) {
            $detail->appendChild($this->el($dom, 'ManufacturerName', (string) $line['manufacturer_name']));
        }

        // Arbitrary merchant attributes -> Extrinsic (must come last in ItemDetail).
        foreach (($line['properties'] ?? []) as $name => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            $extrinsic = $this->el($dom, 'Extrinsic', (string) $value);
            $extrinsic->setAttribute('name', (string) $name);
            $detail->appendChild($extrinsic);
        }

        $item->appendChild($detail);

        return $item;
    }

    private function money(DOMDocument $dom, string $wrapper, float $amount, string $currency): DOMElement
    {
        $el = $dom->createElement($wrapper);
        $money = $this->el($dom, 'Money', number_format($amount, 2, '.', ''));
        $money->setAttribute('currency', $currency);
        $el->appendChild($money);

        return $el;
    }

    private function status(DOMDocument $dom, int $code, string $text): DOMElement
    {
        $status = $dom->createElement('Status');
        $status->setAttribute('code', (string) $code);
        $status->setAttribute('text', $text);

        return $status;
    }

    // ---------------------------------------------------------------------
    // Low-level helpers
    // ---------------------------------------------------------------------

    /**
     * Fresh cXML document with DOCTYPE + root attributes (payloadID, timestamp).
     *
     * @return array{0: DOMDocument, 1: DOMElement}
     */
    private function newDocument(): array
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->formatOutput = true;

        $dtd = $dom->implementation->createDocumentType('cXML', '', self::DTD);
        $dom->appendChild($dtd);

        $cxml = $dom->createElement('cXML');
        $cxml->setAttribute('payloadID', $this->payloadId());
        $cxml->setAttribute('timestamp', date('c'));
        $dom->appendChild($cxml);

        return [$dom, $cxml];
    }

    /** Create an element whose text is added as a text node (escapes & < > safely). */
    private function el(DOMDocument $dom, string $name, string $text = ''): DOMElement
    {
        $el = $dom->createElement($name);
        if ($text !== '') {
            $el->appendChild($dom->createTextNode($text));
        }

        return $el;
    }

    private function payloadId(): string
    {
        return sprintf('%d.%d@punchoutfrog', time(), random_int(1000, 999999));
    }

    /** @return array<string,string> */
    private function readCredential($credential): array
    {
        if (! $credential) {
            return [];
        }

        return array_filter([
            'domain'        => (string) $credential['domain'],
            'identity'      => (string) $credential->Identity,
            'shared_secret' => (string) $credential->SharedSecret,
        ], fn ($v) => $v !== '');
    }

    /** @return array<string,string> */
    private function readExtrinsics($setup): array
    {
        $out = [];
        foreach ($setup->Extrinsic as $extrinsic) {
            $out[(string) $extrinsic['name']] = (string) $extrinsic;
        }

        return $out;
    }
}
