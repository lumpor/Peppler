<?php

namespace Tests\Unit;

use App\Services\Peppol\InvoiceFormatter;
use PHPUnit\Framework\TestCase;

class PeppolInvoiceFormatterTest extends TestCase
{
    private function invoice(array $overrides = []): array
    {
        return array_merge([
            'number'     => 'INV-001',
            'issue_date' => '2026-06-15',
            'due_date'   => '2026-07-15',
            'currency'   => 'EUR',
            'seller'     => [
                'name' => 'Acme AB', 'registration_name' => 'Acme AB',
                'company_id' => '5567703912', 'endpoint_id' => '5567703912',
                'endpoint_scheme' => '0007', 'vat_id' => 'SE556770391201',
                'street' => 'Main 1', 'city' => 'Stockholm', 'postal_zone' => '11111', 'country' => 'SE',
            ],
            'buyer'      => [
                'name' => 'Buyer Corp', 'country' => 'SE', 'vat_id' => 'SE999999999901',
                'endpoint_id' => '5560000000', 'endpoint_scheme' => '0007',
            ],
            'lines'      => [
                ['name' => 'Widget', 'quantity' => 2, 'unit_price' => 100, 'vat_category' => 'S', 'vat_percent' => 25],
            ],
        ], $overrides);
    }

    public function test_it_builds_a_well_formed_bis_invoice(): void
    {
        $xml = (new InvoiceFormatter)->build($this->invoice());

        $dom = new \DOMDocument();
        $this->assertTrue($dom->loadXML($xml), 'invoice must be well-formed XML');

        $this->assertStringContainsString(InvoiceFormatter::CUSTOMIZATION_ID, $xml);
        $this->assertStringContainsString(InvoiceFormatter::PROFILE_ID, $xml);
        $this->assertStringContainsString('<cbc:InvoiceTypeCode>380</cbc:InvoiceTypeCode>', $xml);
        $this->assertStringContainsString('<cbc:DocumentCurrencyCode>EUR</cbc:DocumentCurrencyCode>', $xml);
        $this->assertStringContainsString('<cbc:EndpointID schemeID="0007">5567703912</cbc:EndpointID>', $xml);
        $this->assertStringContainsString('Acme AB', $xml);
        $this->assertStringContainsString('Buyer Corp', $xml);
    }

    public function test_it_computes_totals_correctly(): void
    {
        // 2 x 100 = 200 net; 25% VAT = 50; inclusive = 250.
        $xml = (new InvoiceFormatter)->build($this->invoice());

        $this->assertStringContainsString('<cbc:LineExtensionAmount currencyID="EUR">200.00</cbc:LineExtensionAmount>', $xml);
        $this->assertStringContainsString('<cbc:TaxExclusiveAmount currencyID="EUR">200.00</cbc:TaxExclusiveAmount>', $xml);
        $this->assertStringContainsString('<cbc:TaxAmount currencyID="EUR">50.00</cbc:TaxAmount>', $xml);
        $this->assertStringContainsString('<cbc:TaxInclusiveAmount currencyID="EUR">250.00</cbc:TaxInclusiveAmount>', $xml);
        $this->assertStringContainsString('<cbc:PayableAmount currencyID="EUR">250.00</cbc:PayableAmount>', $xml);
    }

    public function test_it_groups_vat_into_subtotals_per_category(): void
    {
        $xml = (new InvoiceFormatter)->build($this->invoice([
            'lines' => [
                ['name' => 'Standard', 'quantity' => 1, 'unit_price' => 100, 'vat_category' => 'S', 'vat_percent' => 25],
                ['name' => 'Zero',     'quantity' => 1, 'unit_price' => 50,  'vat_category' => 'Z', 'vat_percent' => 0],
            ],
        ]));

        // Two distinct tax categories => two TaxSubtotal blocks.
        $this->assertSame(2, substr_count($xml, '<cac:TaxSubtotal>'));
        $this->assertStringContainsString('<cbc:ID>S</cbc:ID>', $xml);
        $this->assertStringContainsString('<cbc:ID>Z</cbc:ID>', $xml);
        // Total VAT = 25 (only the standard-rated line).
        $this->assertStringContainsString('<cbc:TaxAmount currencyID="EUR">25.00</cbc:TaxAmount>', $xml);
    }
}
