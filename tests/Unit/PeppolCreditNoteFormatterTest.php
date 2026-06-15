<?php

namespace Tests\Unit;

use App\Services\Peppol\CreditNoteFormatter;
use PHPUnit\Framework\TestCase;

class PeppolCreditNoteFormatterTest extends TestCase
{
    private function creditNote(): array
    {
        return [
            'number'            => 'CN-001',
            'issue_date'        => '2026-06-15',
            'currency'          => 'EUR',
            'billing_reference' => 'INV-001',
            'seller' => ['name' => 'Acme AB', 'country' => 'SE', 'company_id' => '5567703912', 'endpoint_id' => '5567703912', 'endpoint_scheme' => '0007', 'vat_id' => 'SE556770391201'],
            'buyer'  => ['name' => 'Buyer Corp', 'country' => 'SE', 'vat_id' => 'SE999999999901'],
            'lines'  => [['name' => 'Widget', 'quantity' => 2, 'unit_price' => 100, 'vat_category' => 'S', 'vat_percent' => 25]],
        ];
    }

    public function test_it_builds_a_credit_note_not_an_invoice(): void
    {
        $xml = (new CreditNoteFormatter)->build($this->creditNote());

        $dom = new \DOMDocument();
        $this->assertTrue($dom->loadXML($xml), 'credit note must be well-formed XML');

        // CreditNote root + namespace, and the credit-note-specific elements.
        $this->assertStringContainsString('<CreditNote', $xml);
        $this->assertStringContainsString('CreditNote-2', $xml);
        $this->assertStringContainsString('<cbc:CreditNoteTypeCode>381</cbc:CreditNoteTypeCode>', $xml);
        $this->assertStringContainsString('<cac:CreditNoteLine>', $xml);
        $this->assertStringContainsString('<cbc:CreditedQuantity unitCode="C62">2.0</cbc:CreditedQuantity>', $xml);
        $this->assertStringNotContainsString('InvoiceTypeCode', $xml);
        $this->assertStringNotContainsString('<cac:InvoiceLine>', $xml);

        // Shared billing customization + reference to the credited invoice.
        $this->assertStringContainsString(CreditNoteFormatter::CUSTOMIZATION_ID, $xml);
        $this->assertStringContainsString('<cac:BillingReference>', $xml);
        $this->assertStringContainsString('<cbc:ID>INV-001</cbc:ID>', $xml);

        // Same total maths as the invoice (2 x 100 @25%).
        $this->assertStringContainsString('<cbc:PayableAmount currencyID="EUR">250.00</cbc:PayableAmount>', $xml);
    }
}
