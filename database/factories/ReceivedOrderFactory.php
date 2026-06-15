<?php

namespace Database\Factories;

use App\Models\ReceivedOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ReceivedOrder>
 */
class ReceivedOrderFactory extends Factory
{
    protected $model = ReceivedOrder::class;

    public function definition(): array
    {
        return [
            'merchant_id'     => \App\Models\Merchant::factory(),
            'format'          => 'peppol-order',
            'order_reference' => fake()->bothify('PO-####'),
            'buyer_name'      => fake()->company(),
            'currency'        => 'EUR',
            'payload'         => '<Order/>',
            'parsed'          => ['format' => 'peppol-order', 'order_id' => 'PO-1', 'lines' => []],
            'status'          => 'received',
        ];
    }
}
