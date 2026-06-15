<?php

namespace Tests\Unit;

use App\Services\Peppol\OrderFormatter;
use PHPUnit\Framework\TestCase;

class PeppolOrderFormatterTest extends TestCase
{
    private function order(array $overrides = []): array
    {
        return array_merge([
            'number'     => 'PO-001',
            'issue_date' => '2026-06-15',
            'currency'   => 'EUR',
            'buyer'      => [
                'name' => 'Buyer Corp', 'country' => 'SE',
                'endpoint_id' => '7300010000001', 'endpoint_scheme' => '0088',
                'company_id' => '556000000001',
            ],
            'seller'     => [
                'name' => 'Acme AB', 'registration_name' => 'Acme AB', 'country' => 'SE',
                'endpoint_id' => '5567703912', 'endpoint_scheme' => '0007', 'company_id' => '5567703912',
            ],
            'lines'      => [
                ['name' => 'Widget', 'quantity' => 10, 'unit_price' => 20, 'vat_category' => 'S', 'vat_percent' => 25, 'sellers_item_id' => 'ART-001'],
            ],
        ], $overrides);
    }

    public function test_it_builds_a_well_formed_bis_order(): void
    {
        $xml = (new OrderFormatter)->build($this->order());

        $dom = new \DOMDocument();
        $this->assertTrue($dom->loadXML($xml), 'order must be well-formed XML');

        $this->assertStringContainsString(OrderFormatter::CUSTOMIZATION_ID, $xml);
        $this->assertStringContainsString(OrderFormatter::PROFILE_ID, $xml);
        $this->assertStringContainsString('<cbc:OrderTypeCode>220</cbc:OrderTypeCode>', $xml);
        $this->assertStringContainsString('<cbc:DocumentCurrencyCode>EUR</cbc:DocumentCurrencyCode>', $xml);

        // Order-specific party wrappers (NOT the invoice's AccountingSupplierParty).
        $this->assertStringContainsString('<cac:BuyerCustomerParty>', $xml);
        $this->assertStringContainsString('<cac:SellerSupplierParty>', $xml);
        $this->assertStringNotContainsString('AccountingSupplierParty', $xml);

        $this->assertStringContainsString('Buyer Corp', $xml);
        $this->assertStringContainsString('Acme AB', $xml);
    }

    public function test_it_uses_order_line_structure_and_totals(): void
    {
        // 10 x 20 = 200 net; 25% VAT = 50; inclusive = 250.
        $xml = (new OrderFormatter)->build($this->order());

        $this->assertStringContainsString('<cac:OrderLine>', $xml);
        $this->assertStringContainsString('<cac:LineItem>', $xml);
        $this->assertStringContainsString('<cbc:Quantity unitCode="C62">10.0</cbc:Quantity>', $xml);
        $this->assertStringContainsString('<cbc:PriceAmount currencyID="EUR">20.00</cbc:PriceAmount>', $xml);
        $this->assertStringContainsString('<cac:SellersItemIdentification>', $xml);

        $this->assertStringContainsString('<cac:AnticipatedMonetaryTotal>', $xml);
        $this->assertStringContainsString('<cbc:LineExtensionAmount currencyID="EUR">200.00</cbc:LineExtensionAmount>', $xml);
        $this->assertStringContainsString('<cbc:TaxInclusiveAmount currencyID="EUR">250.00</cbc:TaxInclusiveAmount>', $xml);
        $this->assertStringContainsString('<cbc:PayableAmount currencyID="EUR">250.00</cbc:PayableAmount>', $xml);
    }
}
