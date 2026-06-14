<?php

namespace App\Services\Punchout;

use App\Models\Merchant;
use DOMDocument;

/**
 * Builds a PEPPOL BIS PunchOut 3.0 response — a UBL 2.1 Catalogue document.
 *
 * As with {@see OciFormatter}, the seller (ProviderParty) is taken from the
 * tenant {@see Merchant} while the buyer (ReceiverParty), currency, VAT and
 * line items are supplied per request. Chemistry-specific item attributes in
 * the original shop code (CAS number, molecular formula, MFCD) are generalised
 * here to an arbitrary `properties` map so any merchant can attach custom
 * AdditionalItemProperty entries.
 *
 * @see https://docs.peppol.eu/poacc/upgrade-3/profiles/63-punchout/
 */
class PeppolFormatter
{
    public const SPEC_ID    = 'urn:fdc:peppol.eu:poacc:trns:punch_out:3';
    public const PROFILE_ID = 'urn:fdc:peppol.eu:poacc:bis:punch_out:3';

    /**
     * Build the raw UBL Catalogue XML string.
     *
     * @param  array<int,array<string,mixed>>  $lines
     * @param  array<string,mixed>             $buyer
     */
    public function buildXml(Merchant $merchant, array $buyer, array $lines, string $currency): string
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->formatOutput = true;

        // Root <Catalogue> with the UBL namespaces.
        $root = $dom->createElementNS('urn:oasis:names:specification:ubl:schema:xsd:Catalogue-2', 'Catalogue');
        $root->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:xsi', 'http://www.w3.org/2001/XMLSchema-instance');
        $root->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:cac', 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2');
        $root->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:cbc', 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2');
        $dom->appendChild($root);

        // Required headers.
        $root->appendChild($dom->createElement('cbc:CustomizationID', self::SPEC_ID));
        $root->appendChild($dom->createElement('cbc:ProfileID', self::PROFILE_ID));
        $root->appendChild($dom->createElement('cbc:ID', uniqid('CAT-', true)));
        $root->appendChild($dom->createElement('cbc:IssueDate', date('Y-m-d')));
        $root->appendChild($dom->createElement('cbc:IssueTime', date('H:i:s')));

        // Seller party (from tenant config).
        $providerParty = $dom->createElement('cac:ProviderParty');
        $providerEndpoint = $dom->createElement('cbc:EndpointID', $merchant->seller_org_number);
        $providerEndpoint->setAttribute('schemeID', $merchant->seller_endpoint_scheme);
        $providerParty->appendChild($providerEndpoint);
        $providerLegalEntity = $dom->createElement('cac:PartyLegalEntity');
        $providerLegalEntity->appendChild($dom->createElement('cbc:RegistrationName', $merchant->seller_name));
        $providerParty->appendChild($providerLegalEntity);
        $root->appendChild($providerParty);

        // Buyer party (from request params).
        $receiverParty = $dom->createElement('cac:ReceiverParty');
        $receiverEndpoint = $dom->createElement('cbc:EndpointID', $this->cleanOrgNumber($buyer['org_number'] ?? ''));
        $receiverEndpoint->setAttribute('schemeID', $buyer['scheme'] ?? '0007');
        $receiverParty->appendChild($receiverEndpoint);
        $receiverLegalEntity = $dom->createElement('cac:PartyLegalEntity');
        $receiverLegalEntity->appendChild($dom->createElement('cbc:RegistrationName', $buyer['name'] ?? ''));
        $receiverParty->appendChild($receiverLegalEntity);
        $root->appendChild($receiverParty);

        foreach (array_values($lines) as $i => $line) {
            $root->appendChild($this->buildCatalogueLine($dom, $buyer, $line, $currency, $i + 1));
        }

        return $dom->saveXML();
    }

    /**
     * Build the document and return it base64-encoded, ready for the
     * `return_object_base64` field of the PEPPOL punch-out response.
     */
    public function buildBase64(Merchant $merchant, array $buyer, array $lines, string $currency): string
    {
        return base64_encode($this->buildXml($merchant, $buyer, $lines, $currency));
    }

    /**
     * The full set of `return_object_*` fields the procurement system expects.
     *
     * @return array<string,string>
     */
    public function responseFields(Merchant $merchant, array $buyer, array $lines, string $currency): array
    {
        return [
            'return_object_spec_id'  => self::PROFILE_ID,
            'return_object_mime'     => 'application/xml',
            'return_object_encoding' => 'UTF-8',
            'return_object_base64'   => $this->buildBase64($merchant, $buyer, $lines, $currency),
        ];
    }

    /**
     * @param  array<string,mixed>  $buyer
     * @param  array<string,mixed>  $line
     */
    private function buildCatalogueLine(DOMDocument $dom, array $buyer, array $line, string $currency, int $id): \DOMElement
    {
        $catalogueLine = $dom->createElement('cac:CatalogueLine');
        $catalogueLine->appendChild($dom->createElement('cbc:ID', (string) $id));

        // RequiredItemLocationQuantity → Price + DeliveryUnit.
        $rilq = $dom->createElement('cac:RequiredItemLocationQuantity');

        $price = $dom->createElement('cac:Price');
        $priceAmount = $dom->createElement('cbc:PriceAmount', number_format((float) ($line['unit_price'] ?? 0), 2, '.', ''));
        $priceAmount->setAttribute('currencyID', $currency);
        $price->appendChild($priceAmount);
        $rilq->appendChild($price);

        $deliveryUnit = $dom->createElement('cac:DeliveryUnit');
        $batchQuantity = $dom->createElement('cbc:BatchQuantity', (string) ($line['quantity'] ?? 1));
        $batchQuantity->setAttribute('unitCode', $line['unit_code'] ?? 'C62');
        $deliveryUnit->appendChild($batchQuantity);
        $rilq->appendChild($deliveryUnit);

        $catalogueLine->appendChild($rilq);

        // Item.
        $item = $dom->createElement('cac:Item');
        $item->appendChild($dom->createElement('cbc:Name', (string) ($line['description'] ?? '')));

        $sellerItemId = $dom->createElement('cac:SellersItemIdentification');
        $sellerItemId->appendChild($dom->createElement('cbc:ID', (string) ($line['item_number'] ?? '')));
        $item->appendChild($sellerItemId);

        // VAT / tax category. Line-level overrides fall back to the buyer.
        $vatCode    = $line['vat_code']    ?? ($buyer['vat_code']    ?? 'S');
        $vatPercent = $line['vat_percent'] ?? ($buyer['vat_percent'] ?? 0);

        $taxCategory = $dom->createElement('cac:ClassifiedTaxCategory');
        $taxCategoryId = $dom->createElement('cbc:ID', (string) $vatCode);
        $taxCategoryId->setAttribute('schemeID', 'UN/ECE 5305');
        $taxCategory->appendChild($taxCategoryId);
        $taxCategory->appendChild($dom->createElement('cbc:Percent', number_format((float) $vatPercent, 2, '.', '')));
        $taxScheme = $dom->createElement('cac:TaxScheme');
        $taxScheme->appendChild($dom->createElement('cbc:ID', 'VAT'));
        $taxCategory->appendChild($taxScheme);
        $item->appendChild($taxCategory);

        // UNSPSC commodity classification.
        if (! empty($line['unspsc'])) {
            $commodityClassification = $dom->createElement('cac:CommodityClassification');
            $itemClassification = $dom->createElement('cbc:ItemClassificationCode', (string) $line['unspsc']);
            $itemClassification->setAttribute('listID', 'UNSPSC');
            $commodityClassification->appendChild($itemClassification);
            $item->appendChild($commodityClassification);
        }

        // Arbitrary merchant-supplied attributes -> AdditionalItemProperty.
        foreach (($line['properties'] ?? []) as $name => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            $property = $dom->createElement('cac:AdditionalItemProperty');
            $property->appendChild($dom->createElement('cbc:Name', (string) $name));
            $property->appendChild($dom->createElement('cbc:Value', (string) $value));
            $item->appendChild($property);
        }

        $catalogueLine->appendChild($item);

        return $catalogueLine;
    }

    private function cleanOrgNumber(string $value): string
    {
        return str_replace(['-', ' '], '', $value);
    }
}
