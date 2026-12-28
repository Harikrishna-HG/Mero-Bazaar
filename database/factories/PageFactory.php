<?php

namespace Database\Factories;

use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Page>
 */
class PageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = ucfirst(fake()->unique()->words(3, true));

        return [
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(100, 9999),
            'content' => '<p>'.fake()->paragraph(5).'</p>',
            'excerpt' => fake()->sentence(15),
            'template' => 'default',
            'is_published' => true,
            'meta_title' => null,
            'meta_description' => null,
        ];
    }
}
