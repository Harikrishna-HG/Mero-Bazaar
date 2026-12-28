<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\ReturnRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReturnRequest>
 */
class ReturnRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'return_number' => 'RT-'.now()->format('Ymd').'-'.fake()->unique()->numerify('#####'),
            'order_id' => Order::factory(),
            'user_id' => User::factory(),
            'status' => 'requested',
            'reason' => fake()->randomElement(['Damaged on arrival', 'Wrong item received', 'Size mismatch']),
            'description' => fake()->paragraph(),
            'resolution' => 'refund',
            'refund_amount' => fake()->numberBetween(10000, 200000),
            'items' => [['product_id' => 1, 'quantity' => 1]],
            'admin_notes' => null,
            'reviewed_by' => null,
            'reviewed_at' => null,
        ];
    }
}
