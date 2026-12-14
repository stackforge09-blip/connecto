<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true).' '.fake()->unique()->numerify('##');

        return [
            'parent_id' => null,
            'name' => Str::title($name),
            'slug' => Str::slug($name),
            'description' => fake()->sentence(),
            'icon_class' => 'bi-briefcase',
            'sort_order' => fake()->numberBetween(1, 100),
            'is_featured' => false,
            'is_active' => true,
        ];
    }
}
