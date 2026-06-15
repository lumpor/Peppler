<?php

namespace App\Services\Inbound;

use RuntimeException;

/**
 * Detects an inbound document's format and dispatches to the right parser.
 * Both a PEPPOL UBL Order and a cXML OrderRequest arrive here (from the Access
 * Point's inbound delivery) and leave as one {@see ParsedOrder}.
 */
class InboundOrderReader
{
    public function __construct(
        private readonly UblOrderParser $ublParser,
        private readonly CxmlOrderRequestParser $cxmlParser,
    ) {
    }

    public function read(string $xml): ParsedOrder
    {
        return match ($this->rootName($xml)) {
            'Order' => $this->ublParser->parse($xml),
            'cXML'  => $this->cxmlParser->parse($xml),
            default => throw new RuntimeException('Unsupported inbound document (expected a UBL Order or cXML OrderRequest).'),
        };
    }

    private function rootName(string $xml): string
    {
        $previous = libxml_use_internal_errors(true);
        $element = simplexml_load_string($xml);
        libxml_use_internal_errors($previous);

        if ($element === false) {
            throw new RuntimeException('Malformed XML in inbound document.');
        }

        return $element->getName();
    }
}
