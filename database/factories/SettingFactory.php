<?php

namespace Database\Factories;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Setting>
 */
class SettingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'key' => 'factory_'.fake()->unique()->slug(),
            'value' => fake()->word(),
            'type' => 'string',
            'group' => 'general',
            'is_public' => true,
            'updated_by' => null,
        ];
    }
}
