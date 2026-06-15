<?php

namespace Tests\Feature;

use App\Services\Peppol\AccessPoint\AccessPointClient;
use App\Services\Peppol\AccessPoint\LoggingAccessPoint;
use App\Services\Peppol\AccessPoint\OutboundDocument;
use Tests\TestCase;

class AccessPointTest extends TestCase
{
    public function test_participant_identifier_is_scheme_colon_value(): void
    {
        $this->assertSame('0007:5567703912', OutboundDocument::participant('0007', '5567703912'));
    }

    public function test_container_resolves_the_log_stub_by_default(): void
    {
        $this->assertInstanceOf(LoggingAccessPoint::class, app(AccessPointClient::class));
    }

    public function test_log_stub_accepts_a_document_and_returns_a_message_id(): void
    {
        $result = (new LoggingAccessPoint)->send(new OutboundDocument(
            senderId: '0007:5567703912',
            receiverId: '0088:7300010000001',
            documentTypeId: 'urn:cen.eu:en16931:2017#compliant#urn:fdc:peppol.eu:2017:poacc:billing:3.0',
            processId: 'urn:fdc:peppol.eu:2017:poacc:billing:01:1.0',
            payload: '<Invoice/>',
        ));

        $this->assertTrue($result->accepted);
        $this->assertNotEmpty($result->messageId);
        $this->assertSame('log-stub', $result->provider);
    }
}
