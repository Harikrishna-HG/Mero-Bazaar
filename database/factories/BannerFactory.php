<?php

namespace Database\Factories;

use App\Models\Banner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Banner>
 */
class BannerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),
            'subtitle' => fake()->sentence(6),
            'description' => fake()->paragraph(),
            'badge_text' => 'Limited Offer',
            'image' => 'banners/'.fake()->slug().'.jpg',
            'mobile_image' => null,
            'cta_text' => 'Shop Now',
            'cta_url' => '/shop',
            'secondary_cta_text' => null,
            'secondary_cta_url' => null,
            'placement' => 'hero',
            'sort_order' => fake()->numberBetween(0, 10),
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
            'is_active' => true,
        ];
    }
}
