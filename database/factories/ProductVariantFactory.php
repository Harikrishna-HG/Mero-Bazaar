<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $storage = fake()->randomElement(['64GB', '128GB', '256GB']);

        return [
            'product_id' => Product::factory(),
            'name' => $storage,
            'sku' => 'MB-VAR-'.fake()->unique()->numerify('######'),
            'price' => fake()->numberBetween(20000, 4000000),
            'compare_price' => null,
            'stock_quantity' => fake()->numberBetween(5, 30),
            'low_stock_threshold' => 5,
            'attributes' => ['Storage' => $storage],
            'image' => null,
            'weight_grams' => fake()->numberBetween(150, 2500),
            'is_active' => true,
        ];
    }
}
