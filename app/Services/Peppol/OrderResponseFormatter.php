<?php

namespace App\Services\Peppol;

use DOMElement;

/**
 * Builds a PEPPOL BIS Ordering 3.0 Order Response (UBL OrderResponse) — the
 * supplier's accept / reject / conditional reply to a received Order.
 *
 * Distinct from the Order: the OrderResponse-2 namespace, the
 * order_response:3 customization, a document-level cbc:OrderResponseCode
 * (AP = accepted, RE = rejected, CA = conditionally accepted, AB = acknowledged),
 * a reference to the original order, per-line cbc:LineStatusCode, and NO
 * monetary totals. Low-level helpers come from {@see UblWriter}.
 *
 * Grounded in https://github.com/OpenPEPPOL/poacc-upgrade-3
 * (structure/syntax/ubl-order-response.xml).
 */
class OrderResponseFormatter extends UblWriter
{
    public const CUSTOMIZATION_ID = 'urn:fdc:peppol.eu:poacc:trns:order_response:3';
    public const PROFILE_ID       = 'urn:fdc:peppol.eu:poacc:bis:ordering:3';

    private const NS_ORDER_RESPONSE = 'urn:oasis:names:specification:ubl:schema:xsd:OrderResponse-2';

    /**
     * @param  array<string,mixed>  $response  number, issue_date?, response_code?,
     *                                          currency, note?, order_reference,
     *                                          seller, buyer, lines[]
     */
    public function build(array $response): string
    {
        $this->currency = strtoupper($response['currency'] ?? 'EUR');
        $root = $this->startDocument('OrderResponse', self::NS_ORDER_RESPONSE);

        $this->append($root, 'cbc:CustomizationID', self::CUSTOMIZATION_ID);
        $this->append($root, 'cbc:ProfileID', self::PROFILE_ID);
        $this->append($root, 'cbc:ID', (string) ($response['number'] ?? ''));
        $this->append($root, 'cbc:IssueDate', (string) ($response['issue_date'] ?? date('Y-m-d')));
        $this->append($root, 'cbc:OrderResponseCode', (string) ($response['response_code'] ?? 'AP'));
        if (! empty($response['note'])) {
            $this->append($root, 'cbc:Note', (string) $response['note']);
        }
        $this->append($root, 'cbc:DocumentCurrencyCode', $this->currency);

        // Reference to the order being responded to.
        $orderRef = $this->el('cac:OrderReference');
        $this->append($orderRef, 'cbc:ID', (string) ($response['order_reference'] ?? ''));
        $root->appendChild($orderRef);

        // The seller responds, so SellerSupplierParty comes first here.
        $root->appendChild($this->party('cac:SellerSupplierParty', $response['seller'] ?? []));
        $root->appendChild($this->party('cac:BuyerCustomerParty', $response['buyer'] ?? []));

        foreach (array_values($response['lines'] ?? []) as $i => $line) {
            $root->appendChild($this->orderLine($i + 1, $line));
        }

        return $this->dom->saveXML();
    }

    /** @param array<string,mixed> $line */
    private function orderLine(int $id, array $line): DOMElement
    {
        $orderLine = $this->el('cac:OrderLine');
        $lineItem  = $this->el('cac:LineItem');

        $this->append($lineItem, 'cbc:ID', (string) ($line['id'] ?? $id));
        $this->append($lineItem, 'cbc:LineStatusCode', (string) ($line['line_status_code'] ?? '5'));

        $qty = $this->append($lineItem, 'cbc:Quantity', $this->num((float) ($line['quantity'] ?? 0)));
        $qty->setAttribute('unitCode', (string) ($line['unit_code'] ?? 'C62'));

        if (isset($line['unit_price'])) {
            $price = $this->el('cac:Price');
            $price->appendChild($this->money('cbc:PriceAmount', round((float) $line['unit_price'], 2)));
            $lineItem->appendChild($price);
        }

        $item = $this->el('cac:Item');
        $this->append($item, 'cbc:Name', (string) ($line['name'] ?? ''));
        if (! empty($line['sellers_item_id'])) {
            $sii = $this->el('cac:SellersItemIdentification');
            $this->append($sii, 'cbc:ID', (string) $line['sellers_item_id']);
            $item->appendChild($sii);
        }
        $lineItem->appendChild($item);

        $orderLine->appendChild($lineItem);

        // Reference to the corresponding line in the original order.
        $ref = $this->el('cac:OrderLineReference');
        $this->append($ref, 'cbc:LineID', (string) ($line['order_line_id'] ?? $line['id'] ?? $id));
        $orderLine->appendChild($ref);

        return $orderLine;
    }
}
