<?php

namespace Database\Factories;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = ucfirst(fake()->unique()->words(3, true));

        return [
            'category_id' => Category::factory(),
            'brand_id' => Brand::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(100, 99999),
            'sku' => 'MB-'.fake()->unique()->numerify('######'),
            'short_description' => fake()->sentence(12),
            'description' => '<p>'.fake()->paragraph(4).'</p>',
            'base_price' => fake()->numberBetween(25000, 5000000),
            'compare_price' => null,
            'has_variants' => false,
            'stock_quantity' => fake()->numberBetween(15, 80),
            'low_stock_threshold' => 5,
            'weight_grams' => fake()->numberBetween(150, 5000),
            'dimensions' => ['length_cm' => 20, 'width_cm' => 15, 'height_cm' => 10],
            'specifications' => ['Warranty' => '1 Year Official Nepal Warranty', 'Origin' => 'Authorized Import'],
            'attributes' => null,
            'status' => 'published',
            'is_active' => true,
            'is_featured' => false,
            'is_new' => false,
            'is_best_seller' => false,
            'sold_count' => 0,
            'rating_avg' => 0,
            'rating_count' => 0,
            'meta_title' => null,
            'meta_description' => null,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'draft',
        ]);
    }

    public function outOfStock(): static
    {
        return $this->state(fn (array $attributes) => [
            'stock_quantity' => 0,
        ]);
    }

    public function featured(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_featured' => true,
        ]);
    }
}
