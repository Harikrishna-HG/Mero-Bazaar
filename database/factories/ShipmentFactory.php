<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Shipment;
use App\Models\ShippingMethod;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Shipment>
 */
class ShipmentFactory extends Factory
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
            'shipping_method_id' => ShippingMethod::factory(),
            'tracking_number' => 'PKT-'.fake()->unique()->numerify('########'),
            'carrier' => fake()->randomElement(['Pathao', 'Kirana', 'Aramex Nepal']),
            'status' => 'pending',
            'shipped_at' => null,
            'delivered_at' => null,
            'estimated_delivery_at' => now()->addDays(3),
            'notes' => null,
        ];
    }
}
