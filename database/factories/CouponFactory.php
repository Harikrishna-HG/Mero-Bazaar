<?php

namespace Database\Factories;

use App\Models\Coupon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Coupon>
 */
class CouponFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'MB'.fake()->unique()->numerify('######'),
            'name' => fake()->words(3, true),
            'description' => fake()->sentence(),
            'type' => 'percentage',
            'value' => 10,
            'min_order_amount' => 100000,
            'max_discount_amount' => 100000,
            'usage_limit' => 100,
            'per_user_limit' => 2,
            'used_count' => 0,
            'starts_at' => now()->subDays(7),
            'expires_at' => now()->addDays(30),
            'is_active' => true,
        ];
    }

    public function percentage(int $value = 10): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'percentage',
            'value' => $value,
        ]);
    }

    public function fixed(int $paisa = 50000): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'fixed',
            'value' => $paisa,
            'max_discount_amount' => null,
        ]);
    }
}
