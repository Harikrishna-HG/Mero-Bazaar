<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Refund;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Refund>
 */
class RefundFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'refund_number' => 'RF-'.now()->format('Ymd').'-'.fake()->unique()->numerify('#####'),
            'request_token' => Str::random(64),
            'order_id' => Order::factory(),
            'payment_transaction_id' => null,
            'processed_by' => null,
            'amount' => fake()->numberBetween(10000, 200000),
            'reason' => 'Customer returned damaged item.',
            'method' => 'gateway',
            'is_partial' => false,
            'status' => 'pending',
            'gateway_reference' => null,
            'mobile' => '98'.fake()->numerify('########'),
            'gateway_response' => null,
            'processed_at' => null,
            'failure_reason' => null,
        ];
    }
}
