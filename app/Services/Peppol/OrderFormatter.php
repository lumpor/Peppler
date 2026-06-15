<?php

namespace App\Services\Peppol;

use DOMElement;

/**
 * Builds a PEPPOL BIS Ordering 3.0 Order (UBL Order).
 *
 * Differs from the billing documents: the Order-2 namespace, the
 * BuyerCustomerParty / SellerSupplierParty wrappers, cbc:Quantity,
 * OrderLine/LineItem nesting, and cac:AnticipatedMonetaryTotal. Low-level
 * helpers come from {@see UblWriter}.
 *
 * Grounded in https://github.com/OpenPEPPOL/poacc-upgrade-3
 * (structure/syntax/ubl-order.xml) and the BIS Ordering 3.0 spec.
 */
class OrderFormatter extends UblWriter
{
    public const CUSTOMIZATION_ID = 'urn:fdc:peppol.eu:poacc:trns:order:3';
    public const PROFILE_ID       = 'urn:fdc:peppol.eu:poacc:bis:ordering:3';

    private const NS_ORDER = 'urn:oasis:names:specification:ubl:schema:xsd:Order-2';

    /**
     * @param  array<string,mixed>  $order  number, issue_date?, order_type_code?,
     *                                       currency, note?, customer_reference?,
     *                                       accounting_cost?, buyer, seller, lines[]
     */
    public function build(array $order): string
    {
        $this->currency = strtoupper($order['currency'] ?? 'EUR');
        $root = $this->startDocument('Order', self::NS_ORDER);

        $this->append($root, 'cbc:CustomizationID', self::CUSTOMIZATION_ID);
        $this->append($root, 'cbc:ProfileID', self::PROFILE_ID);
        $this->append($root, 'cbc:ID', (string) ($order['number'] ?? ''));
        $this->append($root, 'cbc:IssueDate', (string) ($order['issue_date'] ?? date('Y-m-d')));
        $this->append($root, 'cbc:OrderTypeCode', (string) ($order['order_type_code'] ?? '220'));
        if (! empty($order['note'])) {
            $this->append($root, 'cbc:Note', (string) $order['note']);
        }
        $this->append($root, 'cbc:DocumentCurrencyCode', $this->currency);
        if (! empty($order['customer_reference'])) {
            $this->append($root, 'cbc:CustomerReference', (string) $order['customer_reference']);
        }
        if (! empty($order['accounting_cost'])) {
            $this->append($root, 'cbc:AccountingCost', (string) $order['accounting_cost']);
        }

        $root->appendChild($this->party('cac:BuyerCustomerParty', $order['buyer'] ?? []));
        $root->appendChild($this->party('cac:SellerSupplierParty', $order['seller'] ?? []));

        $lines  = array_values($order['lines'] ?? []);
        $totals = $this->computeTotals($lines);

        if ($totals['tax_amount'] > 0) {
            $taxTotal = $this->el('cac:TaxTotal');
            $taxTotal->appendChild($this->money('cbc:TaxAmount', $totals['tax_amount']));
            $root->appendChild($taxTotal);
        }

        $root->appendChild($this->anticipatedTotal($totals));

        foreach ($lines as $i => $line) {
            $root->appendChild($this->orderLine($i + 1, $line));
        }

        return $this->dom->saveXML();
    }

    /**
     * @param  array<int,array<string,mixed>>  $lines
     * @return array{line_extension:float, tax_amount:float}
     */
    private function computeTotals(array $lines): array
    {
        $lineExtension = 0.0;
        $taxAmount     = 0.0;

        foreach ($lines as $line) {
            $net            = round((float) ($line['quantity'] ?? 0) * (float) ($line['unit_price'] ?? 0), 2);
            $lineExtension += $net;
            $taxAmount     += round($net * (float) ($line['vat_percent'] ?? 0) / 100, 2);
        }

        return ['line_extension' => round($lineExtension, 2), 'tax_amount' => round($taxAmount, 2)];
    }

    private function anticipatedTotal(array $totals): DOMElement
    {
        $exclusive = $totals['line_extension'];
        $inclusive = round($exclusive + $totals['tax_amount'], 2);

        $amt = $this->el('cac:AnticipatedMonetaryTotal');
        $amt->appendChild($this->money('cbc:LineExtensionAmount', $exclusive));
        $amt->appendChild($this->money('cbc:TaxExclusiveAmount', $exclusive));
        $amt->appendChild($this->money('cbc:TaxInclusiveAmount', $inclusive));
        $amt->appendChild($this->money('cbc:PayableAmount', $inclusive));

        return $amt;
    }

    /** @param array<string,mixed> $line */
    private function orderLine(int $id, array $line): DOMElement
    {
        $net = round((float) ($line['quantity'] ?? 0) * (float) ($line['unit_price'] ?? 0), 2);

        $orderLine = $this->el('cac:OrderLine');
        $lineItem  = $this->el('cac:LineItem');

        $this->append($lineItem, 'cbc:ID', (string) ($line['id'] ?? $id));

        $qty = $this->append($lineItem, 'cbc:Quantity', $this->num((float) ($line['quantity'] ?? 0)));
        $qty->setAttribute('unitCode', (string) ($line['unit_code'] ?? 'C62'));

        $lineItem->appendChild($this->money('cbc:LineExtensionAmount', $net));

        $price = $this->el('cac:Price');
        $price->appendChild($this->money('cbc:PriceAmount', round((float) ($line['unit_price'] ?? 0), 2)));
        $lineItem->appendChild($price);

        $item = $this->el('cac:Item');
        if (! empty($line['description'])) {
            $this->append($item, 'cbc:Description', (string) $line['description']);
        }
        $this->append($item, 'cbc:Name', (string) ($line['name'] ?? ''));
        if (! empty($line['sellers_item_id'])) {
            $sii = $this->el('cac:SellersItemIdentification');
            $this->append($sii, 'cbc:ID', (string) $line['sellers_item_id']);
            $item->appendChild($sii);
        }
        if (! empty($line['standard_item_id'])) {
            $std   = $this->el('cac:StandardItemIdentification');
            $stdId = $this->append($std, 'cbc:ID', (string) $line['standard_item_id']);
            $stdId->setAttribute('schemeID', (string) ($line['standard_item_scheme'] ?? '0160'));
            $item->appendChild($std);
        }
        $item->appendChild($this->taxCategory((string) ($line['vat_category'] ?? 'S'), (float) ($line['vat_percent'] ?? 0)));
        $lineItem->appendChild($item);

        $orderLine->appendChild($lineItem);

        return $orderLine;
    }
}
