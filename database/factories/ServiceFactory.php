<?php

namespace Database\Factories;

use App\Enums\ServicePriceType;
use App\Models\Business;
use App\Models\Category;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    public function definition(): array
    {
        $name = Str::title(fake()->words(3, true)).' Service';

        return [
            'business_id' => Business::factory(),
            'category_id' => Category::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numerify('####'),
            'short_description' => fake()->sentence(),
            'description' => fake()->paragraph(),
            'price_paise' => fake()->numberBetween(25000, 250000),
            'price_type' => ServicePriceType::StartingFrom,
            'currency' => 'INR',
            'duration_minutes' => 60,
            'is_available' => true,
            'is_featured' => false,
            'sort_order' => 1,
        ];
    }
}
