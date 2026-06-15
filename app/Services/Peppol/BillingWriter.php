<?php

namespace App\Services\Peppol;

use DOMElement;

/**
 * Shared body for the two PEPPOL BIS Billing 3.0 documents — Invoice and
 * Credit Note. They share the same EN 16931 structure (parties, VAT subtotals,
 * legal monetary total) and differ only in a handful of element names, captured
 * in {@see BillingDocType}.
 */
abstract class BillingWriter extends UblWriter
{
    public const CUSTOMIZATION_ID = 'urn:cen.eu:en16931:2017#compliant#urn:fdc:peppol.eu:2017:poacc:billing:3.0';
    public const PROFILE_ID       = 'urn:fdc:peppol.eu:2017:poacc:billing:01:1.0';

    /**
     * @param  array<string,mixed>  $doc  number, issue_date?, due_date?, currency,
     *                                     type_code?, note?, buyer_reference?,
     *                                     billing_reference?, seller, buyer, payment?, lines[]
     */
    protected function buildBilling(array $doc, BillingDocType $type): string
    {
        $this->currency = strtoupper($doc['currency'] ?? 'EUR');
        $root = $this->startDocument($type->root, $type->namespace);

        $this->append($root, 'cbc:CustomizationID', self::CUSTOMIZATION_ID);
        $this->append($root, 'cbc:ProfileID', self::PROFILE_ID);
        $this->append($root, 'cbc:ID', (string) ($doc['number'] ?? ''));
        $this->append($root, 'cbc:IssueDate', (string) ($doc['issue_date'] ?? date('Y-m-d')));
        if ($type->hasDueDate && ! empty($doc['due_date'])) {
            $this->append($root, 'cbc:DueDate', (string) $doc['due_date']);
        }
        $this->append($root, $type->typeCodeElement, (string) ($doc['type_code'] ?? $type->typeCode));
        if (! empty($doc['note'])) {
            $this->append($root, 'cbc:Note', (string) $doc['note']);
        }
        $this->append($root, 'cbc:DocumentCurrencyCode', $this->currency);
        if (! empty($doc['buyer_reference'])) {
            $this->append($root, 'cbc:BuyerReference', (string) $doc['buyer_reference']);
        }

        // A credit note references the invoice it corrects.
        if (! empty($doc['billing_reference'])) {
            $ref    = $this->el('cac:BillingReference');
            $invRef = $this->el('cac:InvoiceDocumentReference');
            $this->append($invRef, 'cbc:ID', (string) $doc['billing_reference']);
            $ref->appendChild($invRef);
            $root->appendChild($ref);
        }

        $root->appendChild($this->party('cac:AccountingSupplierParty', $doc['seller'] ?? []));
        $root->appendChild($this->party('cac:AccountingCustomerParty', $doc['buyer'] ?? []));

        if (! empty($doc['payment'])) {
            $root->appendChild($this->paymentMeans($doc['payment']));
        }

        $lines  = array_values($doc['lines'] ?? []);
        $totals = $this->computeBillingTotals($lines);

        $root->appendChild($this->taxTotal($totals));
        $root->appendChild($this->legalMonetaryTotal($totals));

        foreach ($lines as $i => $line) {
            $root->appendChild($this->billingLine($type, $i + 1, $line));
        }

        return $this->dom->saveXML();
    }

    /**
     * @param  array<int,array<string,mixed>>  $lines
     * @return array{line_extension:float, tax_amount:float, groups:array<string,array{category:string,percent:float,taxable:float,tax:float}>}
     */
    private function computeBillingTotals(array $lines): array
    {
        $lineExtension = 0.0;
        $groups = [];

        foreach ($lines as $line) {
            $net      = round((float) ($line['quantity'] ?? 0) * (float) ($line['unit_price'] ?? 0), 2);
            $category = (string) ($line['vat_category'] ?? 'S');
            $percent  = (float) ($line['vat_percent'] ?? 0);
            $key      = $category.'@'.$percent;

            $lineExtension += $net;
            $groups[$key] ??= ['category' => $category, 'percent' => $percent, 'taxable' => 0.0, 'tax' => 0.0];
            $groups[$key]['taxable'] += $net;
        }

        $taxAmount = 0.0;
        foreach ($groups as &$group) {
            $group['taxable'] = round($group['taxable'], 2);
            $group['tax']     = round($group['taxable'] * $group['percent'] / 100, 2);
            $taxAmount       += $group['tax'];
        }
        unset($group);

        return ['line_extension' => round($lineExtension, 2), 'tax_amount' => round($taxAmount, 2), 'groups' => $groups];
    }

    private function taxTotal(array $totals): DOMElement
    {
        $taxTotal = $this->el('cac:TaxTotal');
        $taxTotal->appendChild($this->money('cbc:TaxAmount', $totals['tax_amount']));

        foreach ($totals['groups'] as $group) {
            $subtotal = $this->el('cac:TaxSubtotal');
            $subtotal->appendChild($this->money('cbc:TaxableAmount', $group['taxable']));
            $subtotal->appendChild($this->money('cbc:TaxAmount', $group['tax']));
            $subtotal->appendChild($this->taxCategory($group['category'], $group['percent'], 'cac:TaxCategory'));
            $taxTotal->appendChild($subtotal);
        }

        return $taxTotal;
    }

    private function legalMonetaryTotal(array $totals): DOMElement
    {
        $exclusive = $totals['line_extension'];
        $inclusive = round($exclusive + $totals['tax_amount'], 2);

        $lmt = $this->el('cac:LegalMonetaryTotal');
        $lmt->appendChild($this->money('cbc:LineExtensionAmount', $exclusive));
        $lmt->appendChild($this->money('cbc:TaxExclusiveAmount', $exclusive));
        $lmt->appendChild($this->money('cbc:TaxInclusiveAmount', $inclusive));
        $lmt->appendChild($this->money('cbc:PayableAmount', $inclusive));

        return $lmt;
    }

    /** @param array<string,mixed> $line */
    private function billingLine(BillingDocType $type, int $id, array $line): DOMElement
    {
        $net = round((float) ($line['quantity'] ?? 0) * (float) ($line['unit_price'] ?? 0), 2);

        $el = $this->el($type->lineElement);
        $this->append($el, 'cbc:ID', (string) ($line['id'] ?? $id));

        $qty = $this->append($el, $type->quantityElement, $this->num((float) ($line['quantity'] ?? 0)));
        $qty->setAttribute('unitCode', (string) ($line['unit_code'] ?? 'C62'));

        $el->appendChild($this->money('cbc:LineExtensionAmount', $net));

        $item = $this->el('cac:Item');
        if (! empty($line['description'])) {
            $this->append($item, 'cbc:Description', (string) $line['description']);
        }
        $this->append($item, 'cbc:Name', (string) ($line['name'] ?? ''));
        if (! empty($line['item_id'])) {
            $std   = $this->el('cac:StandardItemIdentification');
            $stdId = $this->append($std, 'cbc:ID', (string) $line['item_id']);
            $stdId->setAttribute('schemeID', (string) ($line['item_scheme'] ?? '0088'));
            $item->appendChild($std);
        }
        $item->appendChild($this->taxCategory((string) ($line['vat_category'] ?? 'S'), (float) ($line['vat_percent'] ?? 0)));
        $el->appendChild($item);

        $price = $this->el('cac:Price');
        $price->appendChild($this->money('cbc:PriceAmount', round((float) ($line['unit_price'] ?? 0), 2)));
        $el->appendChild($price);

        return $el;
    }

    /** @param array<string,mixed> $payment */
    private function paymentMeans(array $payment): DOMElement
    {
        $means = $this->el('cac:PaymentMeans');
        $code  = $this->append($means, 'cbc:PaymentMeansCode', (string) ($payment['means_code'] ?? '30'));
        if (! empty($payment['means_name'])) {
            $code->setAttribute('name', (string) $payment['means_name']);
        }
        if (! empty($payment['reference'])) {
            $this->append($means, 'cbc:PaymentID', (string) $payment['reference']);
        }
        if (! empty($payment['iban'])) {
            $account = $this->el('cac:PayeeFinancialAccount');
            $this->append($account, 'cbc:ID', (string) $payment['iban']);
            if (! empty($payment['account_name'])) {
                $this->append($account, 'cbc:Name', (string) $payment['account_name']);
            }
            if (! empty($payment['bic'])) {
                $branch = $this->el('cac:FinancialInstitutionBranch');
                $this->append($branch, 'cbc:ID', (string) $payment['bic']);
                $account->appendChild($branch);
            }
            $means->appendChild($account);
        }

        return $means;
    }
}
