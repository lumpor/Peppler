<?php

namespace Tests\Unit;

use App\Models\Merchant;
use App\Services\Punchout\PeppolFormatter;
use PHPUnit\Framework\TestCase;

class PeppolFormatterTest extends TestCase
{
    private function merchant(): Merchant
    {
        return new Merchant([
            'seller_name'            => 'Acme AB',
            'seller_org_number'      => '5567703912',
            'seller_endpoint_scheme' => '0007',
        ]);
    }

    private function args(): array
    {
        return [
            $this->merchant(),
            ['name' => 'Buyer Corp', 'org_number' => '556770-3912', 'scheme' => '0007', 'vat_code' => 'S', 'vat_percent' => 25],
            [[
                'description' => 'Widget, 100ml',
                'item_number' => 'ART-001',
                'unit_price'  => 12.50,
                'quantity'    => 2,
                'unspsc'      => '12352000',
                'properties'  => ['CAS Number' => '64-17-5'],
            ]],
            'EUR',
        ];
    }

    public function test_it_builds_a_valid_ubl_catalogue(): void
    {
        $xml = (new PeppolFormatter)->buildXml(...$this->args());

        // It must be well-formed XML.
        $dom = new \DOMDocument();
        $this->assertTrue($dom->loadXML($xml), 'Catalogue XML should be well-formed');

        $this->assertStringContainsString('<cbc:CustomizationID>'.PeppolFormatter::SPEC_ID, $xml);
        $this->assertStringContainsString('<cbc:ProfileID>'.PeppolFormatter::PROFILE_ID, $xml);
        $this->assertStringContainsString('Acme AB', $xml);          // seller
        $this->assertStringContainsString('Buyer Corp', $xml);       // buyer
        $this->assertStringContainsString('ART-001', $xml);          // item id
        $this->assertStringContainsString('12352000', $xml);         // unspsc
        $this->assertStringContainsString('CAS Number', $xml);       // custom property
        $this->assertStringContainsString('64-17-5', $xml);
    }

    public function test_response_fields_wrap_base64_payload(): void
    {
        $fields = (new PeppolFormatter)->responseFields(...$this->args());

        $this->assertSame(PeppolFormatter::PROFILE_ID, $fields['return_object_spec_id']);
        $this->assertSame('application/xml', $fields['return_object_mime']);
        $this->assertSame('UTF-8', $fields['return_object_encoding']);

        $decoded = base64_decode($fields['return_object_base64'], true);
        $this->assertNotFalse($decoded);
        $this->assertStringContainsString('<Catalogue', $decoded);
    }
}
