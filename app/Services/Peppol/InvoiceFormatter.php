<?php

namespace App\Services\Peppol;

use DOMDocument;
use DOMElement;

/**
 * Builds a PEPPOL BIS Billing 3.0 invoice — a UBL 2.1 Invoice document
 * compliant with EN 16931.
 *
 * Structure, element order, namespaces and the Customization/Profile IDs are
 * taken from the official OpenPEPPOL example (peppol-bis-invoice-3) and the
 * BIS Billing 3.0 spec, not from memory:
 *   https://docs.peppol.eu/poacc/billing/3.0/
 *   https://github.com/OpenPEPPOL/peppol-bis-invoice-3
 *
 * This is a "base" implementation: one VAT scheme, line items grouped into VAT
 * subtotals, no document-level allowances/charges. It covers the mandatory
 * business terms (BT-*) needed for a valid standard-rate invoice.
 *
 * @phpstan-type Party array{name:string, endpoint_id?:string, endpoint_scheme?:string, company_id?:string, vat_id?:string, registration_name?:string, street?:string, additional_street?:string, city?:string, postal_zone?:string, country?:string, contact_name?:string, contact_phone?:string, contact_email?:string}
 * @phpstan-type Line array{name:string, description?:string, quantity:float, unit_code?:string, unit_price:float, vat_category?:string, vat_percent?:float, item_id?:string, item_scheme?:string}
 */
class InvoiceFormatter
{
    public const CUSTOMIZATION_ID = 'urn:cen.eu:en16931:2017#compliant#urn:fdc:peppol.eu:2017:poacc:billing:3.0';
    public const PROFILE_ID       = 'urn:fdc:peppol.eu:2017:poacc:billing:01:1.0';

    private const NS_INVOICE = 'urn:oasis:names:specification:ubl:schema:xsd:Invoice-2';
    private const NS_CAC     = 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2';
    private const NS_CBC     = 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2';

    private DOMDocument $dom;
    private string $currency;

    /**
     * @param  array<string,mixed>  $invoice  number, issue_date, due_date?, currency,
     *                                         buyer_reference?, note?, seller, buyer,
     *                                         payment?, lines[]
     */
    public function build(array $invoice): string
    {
        $this->dom = new DOMDocument('1.0', 'UTF-8');
        $this->dom->formatOutput = true;
        $this->currency = strtoupper($invoice['currency'] ?? 'EUR');

        $root = $this->dom->createElementNS(self::NS_INVOICE, 'Invoice');
        $root->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:cac', self::NS_CAC);
        $root->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:cbc', self::NS_CBC);
        $this->dom->appendChild($root);

        // --- Document header (order is significant) -------------------------
        $this->append($root, 'cbc:CustomizationID', self::CUSTOMIZATION_ID);
        $this->append($root, 'cbc:ProfileID', self::PROFILE_ID);
        $this->append($root, 'cbc:ID', (string) ($invoice['number'] ?? ''));
        $this->append($root, 'cbc:IssueDate', (string) ($invoice['issue_date'] ?? date('Y-m-d')));
        if (! empty($invoice['due_date'])) {
            $this->append($root, 'cbc:DueDate', (string) $invoice['due_date']);
        }
        $this->append($root, 'cbc:InvoiceTypeCode', (string) ($invoice['type_code'] ?? '380'));
        if (! empty($invoice['note'])) {
            $this->append($root, 'cbc:Note', (string) $invoice['note']);
        }
        $this->append($root, 'cbc:DocumentCurrencyCode', $this->currency);
        if (! empty($invoice['buyer_reference'])) {
            $this->append($root, 'cbc:BuyerReference', (string) $invoice['buyer_reference']);
        }

        // --- Parties --------------------------------------------------------
        $root->appendChild($this->party('cac:AccountingSupplierParty', $invoice['seller'] ?? []));
        $root->appendChild($this->party('cac:AccountingCustomerParty', $invoice['buyer'] ?? []));

        // --- Payment (optional) ---------------------------------------------
        if (! empty($invoice['payment'])) {
            $root->appendChild($this->paymentMeans($invoice['payment']));
        }

        // --- Tax + monetary totals + lines ----------------------------------
        $lines = array_values($invoice['lines'] ?? []);
        $totals = $this->computeTotals($lines);

        $root->appendChild($this->taxTotal($totals));
        $root->appendChild($this->legalMonetaryTotal($totals));

        foreach ($lines as $i => $line) {
            $root->appendChild($this->invoiceLine($i + 1, $line));
        }

        return $this->dom->saveXML();
    }

    // -----------------------------------------------------------------------
    // Totals
    // -----------------------------------------------------------------------

    /**
     * @param  array<int,array<string,mixed>>  $lines
     * @return array{line_extension:float, tax_amount:float, groups:array<string,array{category:string,percent:float,taxable:float,tax:float}>}
     */
    private function computeTotals(array $lines): array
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

        return [
            'line_extension' => round($lineExtension, 2),
            'tax_amount'     => round($taxAmount, 2),
            'groups'         => $groups,
        ];
    }

    private function taxTotal(array $totals): DOMElement
    {
        $taxTotal = $this->el('cac:TaxTotal');
        $taxTotal->appendChild($this->money('cbc:TaxAmount', $totals['tax_amount']));

        foreach ($totals['groups'] as $group) {
            $subtotal = $this->el('cac:TaxSubtotal');
            $subtotal->appendChild($this->money('cbc:TaxableAmount', $group['taxable']));
            $subtotal->appendChild($this->money('cbc:TaxAmount', $group['tax']));
            $subtotal->appendChild($this->taxCategory($group['category'], $group['percent']));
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

    // -----------------------------------------------------------------------
    // Parties
    // -----------------------------------------------------------------------

    /** @param array<string,mixed> $p */
    private function party(string $wrapper, array $p): DOMElement
    {
        $wrap  = $this->el($wrapper);
        $party = $this->el('cac:Party');

        if (! empty($p['endpoint_id'])) {
            $endpoint = $this->append($party, 'cbc:EndpointID', (string) $p['endpoint_id']);
            $endpoint->setAttribute('schemeID', (string) ($p['endpoint_scheme'] ?? '0088'));
        }

        if (! empty($p['party_id'])) {
            $pid = $this->el('cac:PartyIdentification');
            $this->append($pid, 'cbc:ID', (string) $p['party_id']);
            $party->appendChild($pid);
        }

        $name = $this->el('cac:PartyName');
        $this->append($name, 'cbc:Name', (string) ($p['name'] ?? ''));
        $party->appendChild($name);

        $party->appendChild($this->postalAddress($p));

        if (! empty($p['vat_id'])) {
            $taxScheme = $this->el('cac:PartyTaxScheme');
            $this->append($taxScheme, 'cbc:CompanyID', (string) $p['vat_id']);
            $scheme = $this->el('cac:TaxScheme');
            $this->append($scheme, 'cbc:ID', 'VAT');
            $taxScheme->appendChild($scheme);
            $party->appendChild($taxScheme);
        }

        $legal = $this->el('cac:PartyLegalEntity');
        $this->append($legal, 'cbc:RegistrationName', (string) ($p['registration_name'] ?? $p['name'] ?? ''));
        if (! empty($p['company_id'])) {
            $companyId = $this->append($legal, 'cbc:CompanyID', (string) $p['company_id']);
            if (! empty($p['company_id_scheme'])) {
                $companyId->setAttribute('schemeID', (string) $p['company_id_scheme']);
            }
        }
        $party->appendChild($legal);

        if (! empty($p['contact_name']) || ! empty($p['contact_email']) || ! empty($p['contact_phone'])) {
            $contact = $this->el('cac:Contact');
            if (! empty($p['contact_name']))  { $this->append($contact, 'cbc:Name', (string) $p['contact_name']); }
            if (! empty($p['contact_phone'])) { $this->append($contact, 'cbc:Telephone', (string) $p['contact_phone']); }
            if (! empty($p['contact_email'])) { $this->append($contact, 'cbc:ElectronicMail', (string) $p['contact_email']); }
            $party->appendChild($contact);
        }

        $wrap->appendChild($party);

        return $wrap;
    }

    /** @param array<string,mixed> $p */
    private function postalAddress(array $p): DOMElement
    {
        $address = $this->el('cac:PostalAddress');
        if (! empty($p['street']))            { $this->append($address, 'cbc:StreetName', (string) $p['street']); }
        if (! empty($p['additional_street'])) { $this->append($address, 'cbc:AdditionalStreetName', (string) $p['additional_street']); }
        if (! empty($p['city']))              { $this->append($address, 'cbc:CityName', (string) $p['city']); }
        if (! empty($p['postal_zone']))       { $this->append($address, 'cbc:PostalZone', (string) $p['postal_zone']); }

        $country = $this->el('cac:Country');
        $this->append($country, 'cbc:IdentificationCode', (string) ($p['country'] ?? ''));
        $address->appendChild($country);

        return $address;
    }

    // -----------------------------------------------------------------------
    // Payment
    // -----------------------------------------------------------------------

    /** @param array<string,mixed> $payment */
    private function paymentMeans(array $payment): DOMElement
    {
        $means = $this->el('cac:PaymentMeans');
        $code = $this->append($means, 'cbc:PaymentMeansCode', (string) ($payment['means_code'] ?? '30'));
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

    // -----------------------------------------------------------------------
    // Lines
    // -----------------------------------------------------------------------

    /** @param array<string,mixed> $line */
    private function invoiceLine(int $id, array $line): DOMElement
    {
        $net = round((float) ($line['quantity'] ?? 0) * (float) ($line['unit_price'] ?? 0), 2);

        $el = $this->el('cac:InvoiceLine');
        $this->append($el, 'cbc:ID', (string) ($line['id'] ?? $id));

        $qty = $this->append($el, 'cbc:InvoicedQuantity', $this->num((float) ($line['quantity'] ?? 0)));
        $qty->setAttribute('unitCode', (string) ($line['unit_code'] ?? 'C62'));

        $el->appendChild($this->money('cbc:LineExtensionAmount', $net));

        $item = $this->el('cac:Item');
        if (! empty($line['description'])) {
            $this->append($item, 'cbc:Description', (string) $line['description']);
        }
        $this->append($item, 'cbc:Name', (string) ($line['name'] ?? ''));
        if (! empty($line['item_id'])) {
            $std = $this->el('cac:StandardItemIdentification');
            $stdId = $this->append($std, 'cbc:ID', (string) $line['item_id']);
            $stdId->setAttribute('schemeID', (string) ($line['item_scheme'] ?? '0088'));
            $item->appendChild($std);
        }
        $item->appendChild($this->taxCategory((string) ($line['vat_category'] ?? 'S'), (float) ($line['vat_percent'] ?? 0), 'cac:ClassifiedTaxCategory'));
        $el->appendChild($item);

        $price = $this->el('cac:Price');
        $price->appendChild($this->money('cbc:PriceAmount', round((float) ($line['unit_price'] ?? 0), 2)));
        $el->appendChild($price);

        return $el;
    }

    // -----------------------------------------------------------------------
    // Shared builders / helpers
    // -----------------------------------------------------------------------

    private function taxCategory(string $category, float $percent, string $wrapper = 'cac:TaxCategory'): DOMElement
    {
        $cat = $this->el($wrapper);
        $this->append($cat, 'cbc:ID', $category);
        $this->append($cat, 'cbc:Percent', $this->num($percent));
        $scheme = $this->el('cac:TaxScheme');
        $this->append($scheme, 'cbc:ID', 'VAT');
        $cat->appendChild($scheme);

        return $cat;
    }

    private function money(string $name, float $amount): DOMElement
    {
        $el = $this->append(null, $name, number_format($amount, 2, '.', ''));
        $el->setAttribute('currencyID', $this->currency);

        return $el;
    }

    private function num(float $value): string
    {
        // Trim trailing zeros but keep at least one decimal place.
        $formatted = rtrim(rtrim(number_format($value, 4, '.', ''), '0'), '.');

        return str_contains($formatted, '.') ? $formatted : $formatted.'.0';
    }

    private function el(string $name): DOMElement
    {
        return $this->dom->createElement($name);
    }

    /** Create $name with a text-node value and (optionally) append it to $parent. */
    private function append(?DOMElement $parent, string $name, string $value): DOMElement
    {
        $el = $this->dom->createElement($name);
        if ($value !== '') {
            $el->appendChild($this->dom->createTextNode($value));
        }
        $parent?->appendChild($el);

        return $el;
    }
}
