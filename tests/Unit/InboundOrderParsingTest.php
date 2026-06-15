<?php

namespace Tests\Unit;

use App\Services\Inbound\CxmlOrderRequestParser;
use App\Services\Inbound\InboundOrderReader;
use App\Services\Inbound\UblOrderParser;
use App\Services\Peppol\OrderFormatter;
use PHPUnit\Framework\TestCase;

class InboundOrderParsingTest extends TestCase
{
    private function ublOrder(): string
    {
        return (new OrderFormatter)->build([
            'number'   => 'PO-77',
            'currency' => 'EUR',
            'buyer'    => ['name' => 'Buyer Corp', 'country' => 'SE', 'endpoint_id' => '7300010000001', 'endpoint_scheme' => '0088'],
            'seller'   => ['name' => 'Acme AB', 'country' => 'SE', 'endpoint_id' => '5567703912', 'endpoint_scheme' => '0007'],
            'lines'    => [['name' => 'Widget', 'quantity' => 5, 'unit_price' => 12, 'sellers_item_id' => 'ART-1']],
        ]);
    }

    private function cxmlOrderRequest(): string
    {
        return <<<XML
        <?xml version="1.0" encoding="UTF-8"?>
        <cXML payloadID="1@x" timestamp="2026-06-15T10:00:00+00:00">
          <Header>
            <From><Credential domain="DUNS"><Identity>buyer123</Identity></Credential></From>
            <To><Credential domain="DUNS"><Identity>seller456</Identity></Credential></To>
            <Sender><Credential domain="DUNS"><Identity>buyer123</Identity></Credential><UserAgent>X</UserAgent></Sender>
          </Header>
          <Request>
            <OrderRequest>
              <OrderRequestHeader orderID="PO-99" orderDate="2026-06-15T10:00:00+00:00" type="new">
                <Total><Money currency="USD">120.00</Money></Total>
                <Contact role="buyer"><Name xml:lang="en">Jane Buyer</Name></Contact>
              </OrderRequestHeader>
              <ItemOut quantity="10" lineNumber="1">
                <ItemID><SupplierPartID>ART-001</SupplierPartID></ItemID>
                <ItemDetail>
                  <UnitPrice><Money currency="USD">12.00</Money></UnitPrice>
                  <Description xml:lang="en">Stapler</Description>
                  <UnitOfMeasure>EA</UnitOfMeasure>
                </ItemDetail>
              </ItemOut>
            </OrderRequest>
          </Request>
        </cXML>
        XML;
    }

    public function test_it_parses_a_ubl_order_round_trip(): void
    {
        $order = (new UblOrderParser)->parse($this->ublOrder());

        $this->assertSame('peppol-order', $order->format);
        $this->assertSame('PO-77', $order->orderId);
        $this->assertSame('EUR', $order->currency);
        $this->assertSame('Buyer Corp', $order->buyer['name']);
        $this->assertSame('5567703912', $order->seller['id']);
        $this->assertCount(1, $order->lines);
        $this->assertSame('Widget', $order->lines[0]['name']);
        $this->assertSame(5.0, $order->lines[0]['quantity']);
        $this->assertSame(12.0, $order->lines[0]['unit_price']);
        $this->assertSame('ART-1', $order->lines[0]['item_id']);
    }

    public function test_it_parses_a_cxml_order_request(): void
    {
        $order = (new CxmlOrderRequestParser)->parse($this->cxmlOrderRequest());

        $this->assertSame('cxml-order-request', $order->format);
        $this->assertSame('PO-99', $order->orderId);
        $this->assertSame('2026-06-15', $order->issueDate);
        $this->assertSame('USD', $order->currency);
        $this->assertSame('Jane Buyer', $order->buyer['name']);
        $this->assertSame('buyer123', $order->buyer['id']);
        $this->assertSame('seller456', $order->seller['id']);
        $this->assertCount(1, $order->lines);
        $this->assertSame('Stapler', $order->lines[0]['name']);
        $this->assertSame(10.0, $order->lines[0]['quantity']);
        $this->assertSame('EA', $order->lines[0]['unit_code']);
        $this->assertSame(12.0, $order->lines[0]['unit_price']);
        $this->assertSame('ART-001', $order->lines[0]['item_id']);
    }

    public function test_reader_dispatches_by_root_element(): void
    {
        $reader = new InboundOrderReader(new UblOrderParser, new CxmlOrderRequestParser);

        $this->assertSame('peppol-order', $reader->read($this->ublOrder())->format);
        $this->assertSame('cxml-order-request', $reader->read($this->cxmlOrderRequest())->format);

        $this->expectExceptionMessage('Unsupported inbound document');
        $reader->read('<SomethingElse/>');
    }
}
