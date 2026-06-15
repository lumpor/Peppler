<?php

namespace App\Services\Inbound;

/**
 * Parses an inbound purchase order document into a {@see ParsedOrder}.
 */
interface OrderParser
{
    public function parse(string $xml): ParsedOrder;
}
