<?php

namespace Tests\Unit;

use App\Models\Merchant;
use App\Services\Punchout\OciFormatter;
use PHPUnit\Framework\TestCase;

class OciFormatterTest extends TestCase
{
    private function merchant(): Merchant
    {
        return new Merchant([
            'seller_name'       => 'Acme AB',
            'seller_org_number' => '5567703912',
        ]);
    }

    private function lines(): array
    {
        return [
            [
                'description' => 'Widget, 100ml',
                'item_number' => 'ART-001',
                'unit_price'  => 12.50,
                'quantity'    => 2,
                'unspsc'      => '12352000',
                'lead_time'   => 5,
            ],
        ];
    }

    public function test_it_builds_standard_oci_headers(): void
    {
        $fields = (new OciFormatter)->format(
            $this->merchant(),
            ['name' => 'Buyer Corp', 'org_number' => '556770-3912'],
            $this->lines(),
            'EUR',
        );

        $this->assertSame('4.0', $fields['INTERFACE_VERSION']);
        $this->assertSame('PunchOutOrderMessage', $fields['MESSAGE_TYPE']);
        $this->assertSame('5567703912', $fields['TO']);
        $this->assertSame('5567703912', $fields['SENDER']);
        $this->assertSame('Acme AB', $fields['USERAGENT']);
        // Buyer org number is normalised (dashes stripped).
        $this->assertSame('5567703912', $fields['FROM']);
    }

    public function test_it_maps_line_items_and_totals(): void
    {
        $fields = (new OciFormatter)->format($this->merchant(), ['org_number' => '5567703912'], $this->lines(), 'EUR');

        $this->assertSame(2, $fields['NEW_ITEM-QUANTITY[1]']);
        $this->assertSame('EA', $fields['NEW_ITEM-UNIT[1]']);
        $this->assertSame('12.50', $fields['NEW_ITEM-PRICE[1]']);
        $this->assertSame('EUR', $fields['NEW_ITEM-CURRENCY[1]']);
        $this->assertSame('ART-001', $fields['NEW_ITEM-VENDORMAT[1]']);
        $this->assertSame('12352000', $fields['NEW_ITEM-MATGROUP[1]']);
        $this->assertSame(5, $fields['NEW_ITEM-LEADTIME[1]']);

        // 12.50 * 2 = 25.00
        $this->assertSame('25.00', $fields['TOTAL']);
        $this->assertSame('EUR', $fields['CURRENCY']);
    }

    public function test_description_is_truncated_to_oci_limit(): void
    {
        $long = str_repeat('A', 80);
        $fields = (new OciFormatter)->format($this->merchant(), ['org_number' => '5567703912'], [[
            'description' => $long,
            'item_number' => 'X',
            'unit_price'  => 1,
            'quantity'    => 1,
        ]], 'EUR');

        $this->assertSame(39, mb_strlen($fields['NEW_ITEM-DESCRIPTION[1]']));
    }
}
