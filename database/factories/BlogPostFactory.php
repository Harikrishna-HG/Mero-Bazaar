<?php

namespace Database\Factories;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<BlogPost>
 */
class BlogPostFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->unique()->sentence(5);

        return [
            'blog_category_id' => BlogCategory::factory(),
            'author_id' => User::factory()->admin(),
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(100, 9999),
            'excerpt' => fake()->sentence(18),
            'content' => '<p>'.fake()->paragraph(5).'</p><p>'.fake()->paragraph(4).'</p>',
            'featured_image' => 'blog/'.fake()->slug().'.jpg',
            'tags' => ['nepal', 'shopping'],
            'status' => 'published',
            'is_featured' => false,
            'published_at' => now()->subDays(fake()->numberBetween(1, 30)),
            'views_count' => fake()->numberBetween(10, 1000),
            'meta_title' => null,
            'meta_description' => null,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'draft',
            'published_at' => null,
        ]);
    }
}
