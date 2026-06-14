<?php

namespace Tests\Feature;

use App\Models\Merchant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PunchoutApiTest extends TestCase
{
    use RefreshDatabase;

    private function payload(): array
    {
        return [
            'currency' => 'EUR',
            'buyer'    => ['name' => 'Buyer Corp', 'org_number' => '5567703912', 'vat_code' => 'S', 'vat_percent' => 25],
            'lines'    => [[
                'description' => 'Widget, 100ml',
                'item_number' => 'ART-001',
                'unit_price'  => 12.50,
                'quantity'    => 2,
                'unspsc'      => '12352000',
            ]],
        ];
    }

    public function test_it_rejects_requests_without_an_api_key(): void
    {
        $this->postJson('/api/v1/punchout/oci/payload', $this->payload())
            ->assertStatus(401);
    }

    public function test_it_rejects_an_invalid_api_key(): void
    {
        $this->withHeaders(['X-API-Key' => 'pk_nope'])
            ->postJson('/api/v1/punchout/oci/payload', $this->payload())
            ->assertStatus(401);
    }

    public function test_it_validates_the_request_body(): void
    {
        $merchant = Merchant::factory()->create();

        $this->withHeaders(['X-API-Key' => $merchant->api_key])
            ->postJson('/api/v1/punchout/oci/payload', ['lines' => []])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['buyer', 'lines']);
    }

    public function test_it_returns_oci_fields(): void
    {
        $merchant = Merchant::factory()->create();

        $this->withHeaders(['X-API-Key' => $merchant->api_key])
            ->postJson('/api/v1/punchout/oci/payload', $this->payload())
            ->assertOk()
            ->assertJsonPath('protocol', 'oci')
            ->assertJsonPath('fields.MESSAGE_TYPE', 'PunchOutOrderMessage')
            ->assertJsonPath('fields.TOTAL', '25.00');
    }

    public function test_it_returns_peppol_fields(): void
    {
        $merchant = Merchant::factory()->create();

        $this->withHeaders(['X-API-Key' => $merchant->api_key])
            ->postJson('/api/v1/punchout/peppol/payload', $this->payload())
            ->assertOk()
            ->assertJsonPath('fields.return_object_mime', 'application/xml');
    }

    public function test_unknown_protocol_is_404(): void
    {
        $merchant = Merchant::factory()->create();

        $this->withHeaders(['X-API-Key' => $merchant->api_key])
            ->postJson('/api/v1/punchout/cxml/payload', $this->payload())
            ->assertStatus(404);
    }
}
