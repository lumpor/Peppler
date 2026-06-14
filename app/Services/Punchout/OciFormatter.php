<?php

namespace App\Services\Punchout;

use App\Models\Merchant;

/**
 * Builds an OCI 4.0 "PunchOutOrderMessage" as a flat field map.
 *
 * Seller identity comes from the {@see Merchant} (tenant config). The buyer,
 * currency and line items arrive per request as plain arrays, so this service
 * holds no global/site state — unlike the original shop implementation which
 * read everything from a hardcoded `\Helper` facade and looked products up in
 * its own database.
 *
 * The returned array is a set of name => value pairs ready to be rendered as
 * hidden <input> fields and POSTed back to the procurement system's HOOK_URL.
 */
class OciFormatter
{
    /**
     * @param  array<int,array<string,mixed>>  $lines   Normalised line items.
     * @param  array<string,mixed>             $buyer   Buyer identity params.
     * @param  array<string,mixed>             $session Optional session params
     *                                                  captured at OCI setup
     *                                                  (BUYERCOOKIE, ~OkCode …).
     * @return array<string,string|int>
     */
    public function format(Merchant $merchant, array $buyer, array $lines, string $currency, array $session = []): array
    {
        $data = [
            // OCI standard headers.
            'INTERFACE_VERSION' => '4.0',
            'MESSAGE_TYPE'      => 'PunchOutOrderMessage',
            'FROM'              => $this->cleanOrgNumber($buyer['org_number'] ?? ''),
            'TO'                => $merchant->seller_org_number,
            'SENDER'            => $merchant->seller_org_number,
            'USERAGENT'         => $merchant->seller_name,
            'BUYERCOOKIE'       => $session['buyer_cookie'] ?? '',
            // SAP-specific fields (echoed back from the setup request).
            '~OkCode'           => $session['okcode'] ?? 'ADDI',
            '~TARGET'           => $session['target'] ?? '_top',
            '~CALLER'           => $session['caller'] ?? 'CTLG',
        ];

        $total = 0.0;

        foreach (array_values($lines) as $i => $line) {
            $index     = $i + 1;
            $unitPrice = (float) ($line['unit_price'] ?? 0);
            $quantity  = (int) ($line['quantity'] ?? 1);
            $total    += $unitPrice * $quantity;

            $data["NEW_ITEM-QUANTITY[$index]"]        = $quantity;
            $data["NEW_ITEM-UNIT[$index]"]            = $line['unit'] ?? 'EA';
            $data["NEW_ITEM-DESCRIPTION[$index]"]     = mb_substr((string) ($line['description'] ?? ''), 0, 39);
            $data["NEW_ITEM-PRICE[$index]"]           = number_format($unitPrice, 2, '.', '');
            $data["NEW_ITEM-CURRENCY[$index]"]        = $currency;
            $data["NEW_ITEM-VENDORMAT[$index]"]       = mb_substr((string) ($line['item_number'] ?? ''), 0, 17);
            $data["NEW_ITEM-EXT_SCHEMA_TYPE[$index]"] = 'UNSPSC';
            $data["NEW_ITEM-MATGROUP[$index]"]        = $line['unspsc'] ?? '';

            if (isset($line['lead_time']) && is_numeric($line['lead_time'])) {
                $data["NEW_ITEM-LEADTIME[$index]"] = $line['lead_time'];
            }
        }

        $data['TOTAL']    = number_format($total, 2, '.', '');
        $data['CURRENCY'] = $currency;

        return $data;
    }

    /**
     * Strip dashes and a leading "SE" so "556770-3912" / "SE5567703912"
     * normalise to a bare numeric organisation number.
     */
    private function cleanOrgNumber(string $value): string
    {
        return str_replace(['-', 'SE'], '', $value);
    }
}
