<?php

namespace Tests\Feature;

use App\Models\Merchant;
use App\Models\ReceivedOrder;
use App\Services\Peppol\OrderFormatter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InboundApiTest extends TestCase
{
    use RefreshDatabase;

    private function postDocument(Merchant $merchant, string $xml)
    {
        // ->call() ignores withHeaders(), so inject headers via server vars.
        $server = $this->transformHeadersToServerVars([
            'X-API-Key'    => $merchant->api_key,
            'Content-Type' => 'application/xml',
        ]);

        return $this->call('POST', '/api/v1/inbound/documents', [], [], [], $server, $xml);
    }

    private function ublOrder(): string
    {
        return (new OrderFormatter)->build([
            'number'   => 'PO-77',
            'currency' => 'EUR',
            'buyer'    => ['name' => 'Buyer Corp', 'country' => 'SE', 'endpoint_id' => '7300010000001', 'endpoint_scheme' => '0088'],
            'seller'   => ['name' => 'Acme AB', 'country' => 'SE'],
            'lines'    => [['name' => 'Widget', 'quantity' => 5, 'unit_price' => 12]],
        ]);
    }

    public function test_it_requires_an_api_key(): void
    {
        $this->call('POST', '/api/v1/inbound/documents', [], [], [], ['CONTENT_TYPE' => 'application/xml'], $this->ublOrder())
            ->assertStatus(401);
    }

    public function test_it_receives_and_stores_a_ubl_order(): void
    {
        $merchant = Merchant::factory()->create();

        $this->postDocument($merchant, $this->ublOrder())
            ->assertStatus(201)
            ->assertJsonPath('order.format', 'peppol-order')
            ->assertJsonPath('order.order_id', 'PO-77');

        $this->assertDatabaseHas('received_orders', [
            'merchant_id'     => $merchant->id,
            'format'          => 'peppol-order',
            'order_reference' => 'PO-77',
        ]);
    }

    public function test_it_receives_a_cxml_order_request(): void
    {
        $merchant = Merchant::factory()->create();

        $cxml = '<cXML><Header><From><Credential domain="DUNS"><Identity>b1</Identity></Credential></From>'
            .'<To><Credential domain="DUNS"><Identity>s1</Identity></Credential></To>'
            .'<Sender><Credential domain="DUNS"><Identity>b1</Identity></Credential></Sender></Header>'
            .'<Request><OrderRequest><OrderRequestHeader orderID="PO-5" orderDate="2026-06-15T00:00:00+00:00">'
            .'<Total><Money currency="USD">10.00</Money></Total></OrderRequestHeader>'
            .'<ItemOut quantity="1" lineNumber="1"><ItemID><SupplierPartID>X1</SupplierPartID></ItemID>'
            .'<ItemDetail><UnitPrice><Money currency="USD">10.00</Money></UnitPrice>'
            .'<Description xml:lang="en">Thing</Description><UnitOfMeasure>EA</UnitOfMeasure></ItemDetail>'
            .'</ItemOut></OrderRequest></Request></cXML>';

        $this->postDocument($merchant, $cxml)
            ->assertStatus(201)
            ->assertJsonPath('order.format', 'cxml-order-request')
            ->assertJsonPath('order.order_id', 'PO-5');
    }

    public function test_it_rejects_an_unsupported_document(): void
    {
        $merchant = Merchant::factory()->create();

        $this->postDocument($merchant, '<SomethingElse/>')
            ->assertStatus(422);
    }

    public function test_it_lists_received_orders_for_the_merchant(): void
    {
        $merchant = Merchant::factory()->create();
        ReceivedOrder::factory()->for($merchant)->count(2)->create();
        ReceivedOrder::factory()->for(Merchant::factory())->create(); // another merchant's

        $this->withHeaders(['X-API-Key' => $merchant->api_key])
            ->getJson('/api/v1/inbound/orders')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }
}
