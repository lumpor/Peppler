<?php

namespace App\Services\Inbound;

use RuntimeException;
use SimpleXMLElement;

/**
 * Parses an inbound PEPPOL BIS Ordering 3.0 Order (UBL Order) into a
 * {@see ParsedOrder}. The inverse of {@see \App\Services\Peppol\OrderFormatter}.
 *
 * Namespaced SimpleXML returns null (not an empty node) for a missing child, so
 * every optional element is read through the null-safe {@see cbc()}/{@see cac()}
 * helpers.
 */
class UblOrderParser implements OrderParser
{
    public const FORMAT = 'peppol-order';

    private const NS_CAC = 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2';
    private const NS_CBC = 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2';

    public function parse(string $xml): ParsedOrder
    {
        $previous = libxml_use_internal_errors(true);
        $order = simplexml_load_string($xml);
        libxml_use_internal_errors($previous);

        if ($order === false) {
            throw new RuntimeException('Malformed UBL Order.');
        }

        $lines = [];
        foreach ($order->children(self::NS_CAC)->OrderLine as $orderLine) {
            $lines[] = $this->line($orderLine);
        }

        return new ParsedOrder(
            format: self::FORMAT,
            orderId: $this->value($this->cbc($order, 'ID')),
            issueDate: $this->value($this->cbc($order, 'IssueDate')) ?: null,
            currency: $this->value($this->cbc($order, 'DocumentCurrencyCode')) ?: 'EUR',
            buyer: $this->party($this->cac($order, 'BuyerCustomerParty')),
            seller: $this->party($this->cac($order, 'SellerSupplierParty')),
            lines: $lines,
        );
    }

    /** @return array<string,string> */
    private function party(?SimpleXMLElement $wrapper): array
    {
        $party = $this->cac($wrapper, 'Party');
        if ($party === null) {
            return ['name' => '', 'id' => '', 'scheme' => ''];
        }

        $endpoint  = $this->cbc($party, 'EndpointID');
        $name      = $this->value($this->cbc($this->cac($party, 'PartyName'), 'Name'));
        $regName   = $this->value($this->cbc($this->cac($party, 'PartyLegalEntity'), 'RegistrationName'));

        return [
            'name'   => $name !== '' ? $name : $regName,
            'id'     => $this->value($endpoint),
            'scheme' => $endpoint !== null ? (string) $endpoint['schemeID'] : '',
        ];
    }

    /** @return array<string,mixed> */
    private function line(SimpleXMLElement $orderLine): array
    {
        $lineItem = $this->cac($orderLine, 'LineItem');
        if ($lineItem === null) {
            return ['id' => '', 'name' => '', 'quantity' => 0.0, 'unit_code' => '', 'unit_price' => 0.0, 'item_id' => ''];
        }

        $quantity = $this->cbc($lineItem, 'Quantity');
        $price    = $this->cbc($this->cac($lineItem, 'Price'), 'PriceAmount');
        $item     = $this->cac($lineItem, 'Item');
        $sellerId = $this->cbc($this->cac($item, 'SellersItemIdentification'), 'ID');

        return [
            'id'         => $this->value($this->cbc($lineItem, 'ID')),
            'name'       => $this->value($this->cbc($item, 'Name')),
            'quantity'   => $quantity !== null ? (float) $quantity : 0.0,
            'unit_code'  => $quantity !== null ? (string) $quantity['unitCode'] : '',
            'unit_price' => $price !== null ? (float) $price : 0.0,
            'item_id'    => $this->value($sellerId),
        ];
    }

    /** First child $name in the cbc namespace, or null. */
    private function cbc(?SimpleXMLElement $el, string $name): ?SimpleXMLElement
    {
        if ($el === null) {
            return null;
        }
        $children = $el->children(self::NS_CBC);

        return isset($children->$name) ? $children->$name : null;
    }

    /** First child $name in the cac namespace, or null. */
    private function cac(?SimpleXMLElement $el, string $name): ?SimpleXMLElement
    {
        if ($el === null) {
            return null;
        }
        $children = $el->children(self::NS_CAC);

        return isset($children->$name) ? $children->$name : null;
    }

    private function value(?SimpleXMLElement $el): string
    {
        return $el !== null ? (string) $el : '';
    }
}
