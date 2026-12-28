<?php

namespace Database\Factories;

use App\Models\PaymentEvent;
use App\Models\PaymentTransaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentEvent>
 */
class PaymentEventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $amount = fake()->numberBetween(10000, 500000);

        return [
            'payment_transaction_id' => PaymentTransaction::factory(),
            'order_id' => null,
            'payment_gateway_id' => null,
            'event_type' => 'payment.initiated',
            'status' => 'pending',
            'signature_valid' => true,
            'amount_expected' => $amount,
            'amount_received' => $amount,
            'payload' => ['source' => 'factory'],
            'ip_address' => fake()->ipv4(),
        ];
    }
}
