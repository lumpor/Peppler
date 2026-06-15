<?php

namespace App\Services\Inbound;

use RuntimeException;
use SimpleXMLElement;

/**
 * Parses an inbound cXML OrderRequest (Ariba/Coupa purchase order) into a
 * {@see ParsedOrder}.
 *
 * Structure from the cXML DTD: OrderRequest(OrderRequestHeader, ItemOut+);
 * OrderRequestHeader @orderID @orderDate, Total/Money@currency; ItemOut
 * @quantity @lineNumber, ItemID/SupplierPartID, ItemDetail(UnitPrice/Money,
 * Description, UnitOfMeasure).
 */
class CxmlOrderRequestParser implements OrderParser
{
    public const FORMAT = 'cxml-order-request';

    public function parse(string $xml): ParsedOrder
    {
        $previous = libxml_use_internal_errors(true);
        $cxml = simplexml_load_string($xml);
        libxml_use_internal_errors($previous);

        if ($cxml === false || ! isset($cxml->Request->OrderRequest)) {
            throw new RuntimeException('Not a cXML OrderRequest.');
        }

        $orderRequest = $cxml->Request->OrderRequest;
        $header       = $orderRequest->OrderRequestHeader;
        $currency     = (string) ($header->Total->Money['currency'] ?? 'USD');

        $lines = [];
        foreach ($orderRequest->ItemOut as $item) {
            $detail  = $item->ItemDetail;
            $lines[] = [
                'id'         => (string) ($item['lineNumber'] ?? (string) (count($lines) + 1)),
                'name'       => (string) ($detail->Description ?? ''),
                'quantity'   => (float) $item['quantity'],
                'unit_code'  => (string) ($detail->UnitOfMeasure ?? ''),
                'unit_price' => (float) ($detail->UnitPrice->Money ?? 0),
                'item_id'    => (string) ($item->ItemID->SupplierPartID ?? ''),
            ];
        }

        return new ParsedOrder(
            format: self::FORMAT,
            orderId: (string) $header['orderID'],
            issueDate: substr((string) $header['orderDate'], 0, 10) ?: null,
            currency: $currency,
            buyer: $this->credentialParty($cxml->Header->From->Credential, (string) ($header->Contact->Name ?? '')),
            seller: $this->credentialParty($cxml->Header->To->Credential, ''),
            lines: $lines,
        );
    }

    /** @return array<string,string> */
    private function credentialParty(?SimpleXMLElement $credential, string $name): array
    {
        return [
            'name'   => $name !== '' ? $name : (string) ($credential->Identity ?? ''),
            'id'     => (string) ($credential->Identity ?? ''),
            'scheme' => (string) ($credential['domain'] ?? ''),
        ];
    }
}
