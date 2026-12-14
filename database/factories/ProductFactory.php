<?php

namespace Database\Factories;

use App\Models\Business;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $name = Str::title(fake()->words(3, true));

        return [
            'business_id' => Business::factory(),
            'category_id' => Category::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numerify('####'),
            'sku' => 'SKU-'.strtoupper(fake()->unique()->bothify('??####')),
            'short_description' => fake()->sentence(),
            'description' => fake()->paragraph(),
            'price_paise' => fake()->numberBetween(10000, 500000),
            'compare_at_price_paise' => null,
            'currency' => 'INR',
            'unit' => fake()->randomElement(['piece', 'kg', 'box', 'pack']),
            'image_path' => null,
            'is_available' => true,
            'is_featured' => false,
            'sort_order' => 1,
        ];
    }
}
