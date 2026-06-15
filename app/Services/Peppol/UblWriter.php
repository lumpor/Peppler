<?php

namespace App\Services\Peppol;

use DOMDocument;
use DOMElement;

/**
 * Shared low-level UBL writing for the PEPPOL document builders (Invoice,
 * Credit Note, Order, Order Response). Holds the DOM helpers, the party /
 * address / tax-category builders, and money/number formatting — everything
 * that was previously duplicated across the individual formatters.
 *
 * Subclasses call {@see startDocument()} with their root element + namespace,
 * set {@see $currency}, and assemble their document-specific structure.
 */
abstract class UblWriter
{
    protected const NS_CAC = 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2';
    protected const NS_CBC = 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2';

    protected DOMDocument $dom;
    protected string $currency = 'EUR';

    /** Begin a UBL document and return its root element (cac/cbc declared). */
    protected function startDocument(string $rootName, string $rootNamespace): DOMElement
    {
        $this->dom = new DOMDocument('1.0', 'UTF-8');
        $this->dom->formatOutput = true;

        $root = $this->dom->createElementNS($rootNamespace, $rootName);
        $root->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:cac', self::NS_CAC);
        $root->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:cbc', self::NS_CBC);
        $this->dom->appendChild($root);

        return $root;
    }

    protected function el(string $name): DOMElement
    {
        return $this->dom->createElement($name);
    }

    /** Create $name with a text-node value (safe escaping) and optionally append it. */
    protected function append(?DOMElement $parent, string $name, string $value = ''): DOMElement
    {
        $el = $this->dom->createElement($name);
        if ($value !== '') {
            $el->appendChild($this->dom->createTextNode($value));
        }
        $parent?->appendChild($el);

        return $el;
    }

    protected function money(string $name, float $amount): DOMElement
    {
        $el = $this->append(null, $name, number_format($amount, 2, '.', ''));
        $el->setAttribute('currencyID', $this->currency);

        return $el;
    }

    /** Decimal with trailing zeros trimmed but at least one decimal place. */
    protected function num(float $value): string
    {
        $formatted = rtrim(rtrim(number_format($value, 4, '.', ''), '0'), '.');

        return str_contains($formatted, '.') ? $formatted : $formatted.'.0';
    }

    /**
     * Build a party wrapped in $wrapper (e.g. cac:AccountingSupplierParty,
     * cac:BuyerCustomerParty). Sub-elements are emitted only when the relevant
     * data is present, so the same builder serves the rich invoice/order parties
     * and the minimal order-response party.
     *
     * @param  array<string,mixed>  $p
     */
    protected function party(string $wrapper, array $p): DOMElement
    {
        $wrap  = $this->el($wrapper);
        $party = $this->el('cac:Party');

        if (! empty($p['endpoint_id'])) {
            $endpoint = $this->append($party, 'cbc:EndpointID', (string) $p['endpoint_id']);
            $endpoint->setAttribute('schemeID', (string) ($p['endpoint_scheme'] ?? '0088'));
        }

        if (! empty($p['party_id'])) {
            $pid  = $this->el('cac:PartyIdentification');
            $idEl = $this->append($pid, 'cbc:ID', (string) $p['party_id']);
            if (! empty($p['party_id_scheme'])) {
                $idEl->setAttribute('schemeID', (string) $p['party_id_scheme']);
            }
            $party->appendChild($pid);
        }

        if (! empty($p['name'])) {
            $name = $this->el('cac:PartyName');
            $this->append($name, 'cbc:Name', (string) $p['name']);
            $party->appendChild($name);
        }

        if ($this->hasAddress($p)) {
            $party->appendChild($this->postalAddress($p));
        }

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
    protected function postalAddress(array $p): DOMElement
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

    protected function taxCategory(string $category, float $percent, string $wrapper = 'cac:ClassifiedTaxCategory'): DOMElement
    {
        $cat = $this->el($wrapper);
        $this->append($cat, 'cbc:ID', $category);
        $this->append($cat, 'cbc:Percent', $this->num($percent));
        $scheme = $this->el('cac:TaxScheme');
        $this->append($scheme, 'cbc:ID', 'VAT');
        $cat->appendChild($scheme);

        return $cat;
    }

    /** @param array<string,mixed> $p */
    private function hasAddress(array $p): bool
    {
        return ! empty($p['country']) || ! empty($p['street']) || ! empty($p['city']) || ! empty($p['postal_zone']);
    }
}
