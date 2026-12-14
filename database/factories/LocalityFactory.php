<?php

namespace Database\Factories;

use App\Models\City;
use App\Models\Locality;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Locality>
 */
class LocalityFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->streetName();

        return [
            'city_id' => City::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'pincode' => fake()->numerify('######'),
            'latitude' => fake()->latitude(8.0, 34.0),
            'longitude' => fake()->longitude(68.0, 96.0),
            'is_active' => true,
        ];
    }
}
