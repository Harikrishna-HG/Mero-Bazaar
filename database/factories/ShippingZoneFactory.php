<?php

namespace Database\Factories;

use App\Models\Address;
use App\Models\ShippingMethod;
use App\Models\ShippingZone;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShippingZone>
 */
class ShippingZoneFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'shipping_method_id' => ShippingMethod::factory(),
            'name' => 'All Nepal',
            'province' => fake()->randomElement(Address::PROVINCES),
            'district' => null,
            'rate' => fake()->numberBetween(5000, 25000),
            'free_shipping_threshold' => null,
            'estimated_days_min' => 2,
            'estimated_days_max' => 5,
            'is_active' => true,
        ];
    }
}
