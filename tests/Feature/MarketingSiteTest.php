<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketingSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_is_public_and_lists_services(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Peppler')
            ->assertSee('PEPPOL Billing')
            ->assertSee('WooCommerce plugin');
    }

    public function test_services_page_renders_each_service_anchor(): void
    {
        $response = $this->get('/services')->assertOk();

        foreach (config('marketing.services') as $service) {
            $response->assertSee('id="'.$service['key'].'"', false);
            $response->assertSee($service['name']);
        }
    }

    public function test_contact_page_renders_the_form(): void
    {
        $this->get('/contact')
            ->assertOk()
            ->assertSee('Send us a message');
    }

    public function test_contact_form_stores_a_message(): void
    {
        $response = $this->post('/contact', [
            'name'    => 'Dana Buyer',
            'email'   => 'dana@buyer.example',
            'company' => 'Buyer Corp',
            'phone'   => '+46 70 000 0000',
            'service' => 'PEPPOL Billing',
            'message' => 'We need PEPPOL invoicing for our Magento shop.',
        ]);

        $response->assertRedirect(route('contact'));
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('contact_messages', [
            'email'   => 'dana@buyer.example',
            'company' => 'Buyer Corp',
            'service' => 'PEPPOL Billing',
        ]);

        $this->assertSame(1, ContactMessage::count());
    }

    public function test_contact_form_validates_required_fields(): void
    {
        $this->post('/contact', [])
            ->assertSessionHasErrors(['name', 'email', 'company', 'message']);

        $this->assertSame(0, ContactMessage::count());
    }
}
