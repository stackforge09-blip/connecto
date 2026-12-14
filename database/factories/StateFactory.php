<?php

namespace Database\Factories;

use App\Models\State;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<State>
 */
class StateFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->state().' '.fake()->unique()->numerify('##');

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'iso_code' => strtoupper(fake()->unique()->lexify('??')),
            'tin_code' => fake()->unique()->numerify('##'),
            'type' => 'state',
            'is_active' => true,
            'sort_order' => fake()->numberBetween(1, 50),
        ];
    }
}
