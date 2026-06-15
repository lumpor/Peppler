<?php

namespace Tests\Unit;

use App\Services\Peppol\OrderResponseFormatter;
use PHPUnit\Framework\TestCase;

class PeppolOrderResponseFormatterTest extends TestCase
{
    private function response(array $overrides = []): array
    {
        return array_merge([
            'number'          => 'OR-001',
            'issue_date'      => '2026-06-15',
            'currency'        => 'EUR',
            'order_reference' => 'PO-001',
            'seller' => ['name' => 'Acme AB', 'registration_name' => 'Acme AB', 'endpoint_id' => '5567703912', 'endpoint_scheme' => '0007'],
            'buyer'  => ['name' => 'Buyer Corp', 'endpoint_id' => '7300010000001', 'endpoint_scheme' => '0088'],
            'lines'  => [['id' => '1', 'name' => 'Widget', 'quantity' => 10, 'line_status_code' => '5', 'unit_price' => 20]],
        ], $overrides);
    }

    public function test_it_builds_a_well_formed_order_response(): void
    {
        $xml = (new OrderResponseFormatter)->build($this->response());

        $dom = new \DOMDocument();
        $this->assertTrue($dom->loadXML($xml), 'order response must be well-formed XML');

        $this->assertStringContainsString('<OrderResponse', $xml);
        $this->assertStringContainsString('OrderResponse-2', $xml);
        $this->assertStringContainsString(OrderResponseFormatter::CUSTOMIZATION_ID, $xml);
        $this->assertStringContainsString('<cbc:OrderResponseCode>AP</cbc:OrderResponseCode>', $xml);
        $this->assertStringContainsString('<cac:OrderReference>', $xml);
        $this->assertStringContainsString('<cbc:ID>PO-001</cbc:ID>', $xml);

        // Per-line status, and NO document-level monetary totals.
        $this->assertStringContainsString('<cbc:LineStatusCode>5</cbc:LineStatusCode>', $xml);
        $this->assertStringNotContainsString('AnticipatedMonetaryTotal', $xml);
        $this->assertStringNotContainsString('LegalMonetaryTotal', $xml);
    }

    public function test_response_code_can_be_a_rejection(): void
    {
        $xml = (new OrderResponseFormatter)->build($this->response(['response_code' => 'RE']));

        $this->assertStringContainsString('<cbc:OrderResponseCode>RE</cbc:OrderResponseCode>', $xml);
    }
}
