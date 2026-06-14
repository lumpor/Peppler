<?php

namespace Tests\Unit;

use App\Models\Merchant;
use App\Services\Punchout\CxmlFormatter;
use PHPUnit\Framework\TestCase;

class CxmlFormatterTest extends TestCase
{
    private function credentials(): array
    {
        return [
            'from'   => ['domain' => 'NetworkId', 'identity' => 'buyer'],
            'to'     => ['domain' => 'DUNS', 'identity' => 'acme'],
            'sender' => ['domain' => 'NetworkId', 'identity' => 'buyer'],
        ];
    }

    private function lines(): array
    {
        return [[
            'description' => 'Swingline 747 Stapler',
            'item_number' => 'ART-001',
            'unit_price'  => 12.50,
            'quantity'    => 2,
            'unit'        => 'EA',
            'unspsc'      => '44121615',
            'properties'  => ['ImageURL' => 'https://example.com/a.jpg'],
        ]];
    }

    public function test_order_message_is_well_formed_and_structured(): void
    {
        $xml = (new CxmlFormatter)->orderMessage($this->credentials(), 'cookie-123', $this->lines(), 'EUR');

        $dom = new \DOMDocument();
        $this->assertTrue($dom->loadXML($xml), 'order message must be well-formed XML');

        // Header credentials.
        $this->assertStringContainsString('<Credential domain="DUNS">', $xml);
        $this->assertStringContainsString('<Identity>acme</Identity>', $xml);

        // PunchOutOrderMessage structure.
        $this->assertStringContainsString('<BuyerCookie>cookie-123</BuyerCookie>', $xml);
        $this->assertStringContainsString('<PunchOutOrderMessageHeader operationAllowed="create">', $xml);
        // Total = 12.50 * 2
        $this->assertStringContainsString('<Money currency="EUR">25.00</Money>', $xml);

        // ItemIn / ItemDetail in DTD order.
        $this->assertStringContainsString('<ItemIn quantity="2">', $xml);
        $this->assertStringContainsString('<SupplierPartID>ART-001</SupplierPartID>', $xml);
        $this->assertStringContainsString('<Money currency="EUR">12.50</Money>', $xml);
        $this->assertStringContainsString('xml:lang="en"', $xml);
        $this->assertStringContainsString('<UnitOfMeasure>EA</UnitOfMeasure>', $xml);
        $this->assertStringContainsString('<Classification domain="UNSPSC">44121615</Classification>', $xml);
        $this->assertStringContainsString('<Extrinsic name="ImageURL">', $xml);
    }

    public function test_setup_response_carries_start_page(): void
    {
        $xml = (new CxmlFormatter)->setupResponse('https://shop.example.com/punchout?punchout_session=tok');

        $this->assertStringContainsString('<Status code="200" text="OK"', $xml);
        $this->assertStringContainsString('<PunchOutSetupResponse>', $xml);
        // The & in the query string must be escaped in the text node.
        $this->assertStringContainsString('punchout_session=tok', $xml);
        $this->assertStringContainsString('<StartPage>', $xml);
    }

    public function test_it_parses_a_setup_request(): void
    {
        $request = <<<XML
        <?xml version="1.0" encoding="UTF-8"?>
        <cXML payloadID="1@example.com" timestamp="2018-10-09T02:06:05+00:00">
          <Header>
            <From><Credential domain="NetworkId"><Identity>buyer</Identity></Credential></From>
            <To><Credential domain="DUNS"><Identity>acme</Identity></Credential></To>
            <Sender>
              <Credential domain="NetworkId"><Identity>buyer</Identity><SharedSecret>s3cr3t</SharedSecret></Credential>
              <UserAgent>App v1</UserAgent>
            </Sender>
          </Header>
          <Request>
            <PunchOutSetupRequest operation="create">
              <BuyerCookie>abc123</BuyerCookie>
              <Extrinsic name="UserEmail">jdoe@example.com</Extrinsic>
              <BrowserFormPost><URL>https://buyer.example.com/cxml_cart</URL></BrowserFormPost>
            </PunchOutSetupRequest>
          </Request>
        </cXML>
        XML;

        $parsed = (new CxmlFormatter)->parseSetupRequest($request);

        $this->assertSame('create', $parsed['operation']);
        $this->assertSame('abc123', $parsed['buyer_cookie']);
        $this->assertSame('https://buyer.example.com/cxml_cart', $parsed['return_url']);
        $this->assertSame('buyer', $parsed['credentials']['from']['identity']);
        $this->assertSame('acme', $parsed['credentials']['to']['identity']);
        $this->assertSame('s3cr3t', $parsed['credentials']['sender']['shared_secret']);
        $this->assertSame('jdoe@example.com', $parsed['extrinsics']['UserEmail']);
    }

    public function test_authentication_against_shared_secret(): void
    {
        $cxml = new CxmlFormatter;
        $parsed = ['credentials' => ['sender' => ['shared_secret' => 's3cr3t']]];

        $open = new Merchant(['cxml_shared_secret' => null]);
        $this->assertTrue($cxml->authenticate($open, $parsed), 'no configured secret = open');

        $secured = new Merchant(['cxml_shared_secret' => 's3cr3t']);
        $this->assertTrue($cxml->authenticate($secured, $parsed));

        $wrong = new Merchant(['cxml_shared_secret' => 'different']);
        $this->assertFalse($cxml->authenticate($wrong, $parsed));
    }
}
