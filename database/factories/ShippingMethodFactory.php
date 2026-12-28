<?php

namespace Database\Factories;

use App\Models\ShippingMethod;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ShippingMethod>
 */
class ShippingMethodFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = ucfirst(fake()->unique()->words(2, true));
        $slug = Str::slug($name);

        return [
            'name' => $name,
            'code' => Str::upper(Str::slug($name, '_')).'_'.fake()->unique()->numerify('##'),
            'slug' => $slug.'-'.fake()->unique()->numerify('##'),
            'description' => fake()->sentence(),
            'base_rate' => fake()->numberBetween(5000, 30000),
            'estimated_days_min' => 2,
            'estimated_days_max' => 5,
            'is_active' => true,
            'sort_order' => fake()->numberBetween(0, 10),
        ];
    }
}
