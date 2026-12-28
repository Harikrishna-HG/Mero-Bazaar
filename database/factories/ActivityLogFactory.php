<?php

namespace Database\Factories;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ActivityLog>
 */
class ActivityLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'action' => fake()->randomElement(['order.created', 'product.updated', 'settings.updated', 'user.login']),
            'auditable_type' => null,
            'auditable_id' => null,
            'description' => fake()->sentence(),
            'properties' => ['source' => 'factory'],
            'ip_address' => fake()->ipv4(),
            'user_agent' => 'Mozilla/5.0 (compatible; MeroBazaarFactory/1.0)',
        ];
    }
}
