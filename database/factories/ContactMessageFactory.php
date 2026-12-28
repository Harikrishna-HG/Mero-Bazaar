<?php

namespace Database\Factories;

use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContactMessage>
 */
class ContactMessageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => null,
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '98'.fake()->numerify('########'),
            'subject' => fake()->sentence(5),
            'message' => fake()->paragraph(),
            'status' => 'new',
            'admin_notes' => null,
            'replied_at' => null,
            'replied_by' => null,
            'ip_address' => fake()->ipv4(),
        ];
    }

    public function replied(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'replied',
            'replied_at' => now()->subDay(),
            'replied_by' => User::factory()->admin(),
            'admin_notes' => 'Resolved by support team.',
        ]);
    }
}
