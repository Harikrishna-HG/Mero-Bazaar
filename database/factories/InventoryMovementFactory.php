<?php

namespace Database\Factories;

use App\Models\InventoryMovement;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InventoryMovement>
 */
class InventoryMovementFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $before = fake()->numberBetween(10, 100);
        $quantity = fake()->numberBetween(1, 5);

        return [
            'product_id' => Product::factory(),
            'product_variant_id' => null,
            'user_id' => null,
            'order_id' => null,
            'type' => 'restock',
            'quantity' => $quantity,
            'stock_before' => $before,
            'stock_after' => $before + $quantity,
            'reason' => 'Initial warehouse restock',
            'reference' => 'FACTORY-'.fake()->numerify('#####'),
        ];
    }
}
