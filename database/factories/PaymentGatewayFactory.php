<?php

namespace Database\Factories;

use App\Models\PaymentGateway;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentGateway>
 */
class PaymentGatewayFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $code = fake()->unique()->bothify('gw??###');

        return [
            'code' => $code,
            'name' => fake()->words(2, true),
            'description' => fake()->sentence(),
            'is_enabled' => false,
            'is_sandbox' => true,
            'is_default' => false,
            'display_order' => fake()->numberBetween(0, 10),
            'merchant_id' => null,
            'public_key' => null,
            'secret_key' => null,
            'extra_config' => null,
            'last_updated_by' => null,
        ];
    }

    public function esewa(): static
    {
        return $this->state(fn (array $attributes) => [
            'code' => 'esewa',
            'name' => 'eSewa',
            'display_order' => 1,
        ]);
    }

    public function khalti(): static
    {
        return $this->state(fn (array $attributes) => [
            'code' => 'khalti',
            'name' => 'Khalti',
            'display_order' => 2,
        ]);
    }

    public function cod(): static
    {
        return $this->state(fn (array $attributes) => [
            'code' => 'cod',
            'name' => 'Cash on Delivery',
            'is_enabled' => true,
            'is_default' => true,
            'display_order' => 3,
        ]);
    }
}
