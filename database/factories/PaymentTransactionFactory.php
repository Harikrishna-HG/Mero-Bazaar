<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\PaymentGateway;
use App\Models\PaymentTransaction;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PaymentTransaction>
 */
class PaymentTransactionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'payment_gateway_id' => PaymentGateway::factory(),
            'user_id' => null,
            'amount' => fake()->numberBetween(10000, 500000),
            'currency' => 'NPR',
            'status' => 'pending',
            'transaction_uuid' => (string) Str::uuid(),
            'pidx' => null,
            'gateway_transaction_id' => null,
            'payment_url' => null,
            'request_payload' => null,
            'response_payload' => null,
            'verified_at' => null,
            'paid_at' => null,
            'failed_at' => null,
            'failure_reason' => null,
            'idempotency_key' => null,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'paid',
            'gateway_transaction_id' => '9'.fake()->unique()->numerify('#######'),
            'verified_at' => now(),
            'paid_at' => now(),
        ]);
    }
}
