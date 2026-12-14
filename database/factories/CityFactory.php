<?php

namespace Database\Factories;

use App\Models\City;
use App\Models\State;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<City>
 */
class CityFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->city();

        return [
            'state_id' => State::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'district_name' => $name.' District',
            'std_code' => '0'.fake()->numerify('##'),
            'latitude' => fake()->latitude(8.0, 34.0),
            'longitude' => fake()->longitude(68.0, 96.0),
            'is_major' => fake()->boolean(30),
            'is_active' => true,
            'sort_order' => fake()->numberBetween(1, 100),
        ];
    }
}
