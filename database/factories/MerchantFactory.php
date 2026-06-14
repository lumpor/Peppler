<?php

namespace Database\Factories;

use App\Models\Merchant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Merchant>
 */
class MerchantFactory extends Factory
{
    protected $model = Merchant::class;

    public function definition(): array
    {
        return [
            'name'                   => fake()->company(),
            'email'                  => fake()->unique()->safeEmail(),
            'password'               => 'password',
            'public_id'              => (string) Str::ulid(),
            'api_key'                => 'pk_'.Str::random(48),
            'seller_name'            => fake()->company().' AB',
            'seller_org_number'      => '5567703912',
            'seller_endpoint_scheme' => '0007',
            'default_currency'       => 'EUR',
            'storefront_url'         => 'https://shop.example.com/punchout',
            'cxml_domain'            => 'DUNS',
            'cxml_identity'          => (string) fake()->numerify('#########'),
            'cxml_shared_secret'     => null,
        ];
    }
}
