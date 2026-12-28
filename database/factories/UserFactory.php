<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $firstNames = ['Aarav', 'Sita', 'Bibek', 'Anita', 'Rohan', 'Prakriti', 'Suman', 'Kritika', 'Nikhil', 'Pooja', 'Ramesh', 'Sunita', 'Dipesh', 'Sabina', 'Bikash', 'Nisha'];
        $lastNames = ['Karki', 'Tamang', 'Gurung', 'Shrestha', 'Thapa', 'Rai', 'Lama', 'Paudel', 'Adhikari', 'Kc', 'Bhattarai', 'Chhetri', 'Magar', 'Basnet', 'Dhakal', 'Neupane'];

        return [
            'name' => fake()->randomElement($firstNames).' '.fake()->randomElement($lastNames),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'role' => 'customer',
            'phone' => '9'.fake()->randomElement([6, 7, 8]).fake()->unique()->numerify('########'),
            'is_active' => true,
            'last_login_at' => null,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function customer(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'customer',
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'admin',
        ]);
    }

    public function superAdmin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'super_admin',
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
