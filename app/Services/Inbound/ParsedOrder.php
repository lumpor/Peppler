<?php

namespace App\Services\Inbound;

/**
 * The normalized result of parsing an inbound purchase order — the single shape
 * both the PEPPOL UBL Order and the cXML OrderRequest are mapped to, so the
 * merchant's shop only ever deals with one structure.
 */
final class ParsedOrder
{
    /**
     * @param  array<string,string>             $buyer  name, id, scheme
     * @param  array<string,string>             $seller name, id, scheme
     * @param  array<int,array<string,mixed>>   $lines  id, name, quantity, unit_code, unit_price, item_id
     */
    public function __construct(
        public readonly string $format,
        public readonly string $orderId,
        public readonly ?string $issueDate,
        public readonly string $currency,
        public readonly array $buyer,
        public readonly array $seller,
        public readonly array $lines,
    ) {
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'format'     => $this->format,
            'order_id'   => $this->orderId,
            'issue_date' => $this->issueDate,
            'currency'   => $this->currency,
            'buyer'      => $this->buyer,
            'seller'     => $this->seller,
            'lines'      => $this->lines,
        ];
    }
}
