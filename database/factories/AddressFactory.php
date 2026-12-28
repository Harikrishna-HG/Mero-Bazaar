<?php

namespace Database\Factories;

use App\Models\Address;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Address>
 */
class AddressFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $locations = [
            ['province' => 'Bagmati', 'district' => 'Kathmandu', 'municipality' => 'Kathmandu Metropolitan City', 'street' => 'New Road'],
            ['province' => 'Bagmati', 'district' => 'Lalitpur', 'municipality' => 'Lalitpur Metropolitan City', 'street' => 'Pulchowk'],
            ['province' => 'Bagmati', 'district' => 'Bhaktapur', 'municipality' => 'Bhaktapur Municipality', 'street' => 'Taumadhi'],
            ['province' => 'Gandaki', 'district' => 'Kaski', 'municipality' => 'Pokhara Metropolitan City', 'street' => 'Lakeside'],
            ['province' => 'Bagmati', 'district' => 'Chitwan', 'municipality' => 'Bharatpur Metropolitan City', 'street' => 'Narayanghat Road'],
            ['province' => 'Koshi', 'district' => 'Morang', 'municipality' => 'Biratnagar Metropolitan City', 'street' => 'Main Road'],
        ];

        $location = fake()->randomElement($locations);

        return [
            'user_id' => User::factory(),
            'label' => fake()->randomElement(['Home', 'Office', 'Other']),
            'full_name' => fake()->name(),
            'phone' => '98'.fake()->numerify('########'),
            'province' => $location['province'],
            'district' => $location['district'],
            'municipality' => $location['municipality'],
            'ward_number' => (string) fake()->numberBetween(1, 32),
            'street' => $location['street'],
            'landmark' => fake()->optional()->randomElement(['Near Temple', 'Opposite City Hall', 'Beside Police Station']),
            'postal_code' => (string) fake()->numberBetween(10000, 99999),
            'is_default' => true,
        ];
    }
}
