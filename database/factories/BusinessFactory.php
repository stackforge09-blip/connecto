<?php

namespace Database\Factories;

use App\Enums\BusinessStatus;
use App\Enums\VerificationStatus;
use App\Models\Business;
use App\Models\Category;
use App\Models\City;
use App\Models\State;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Business>
 */
class BusinessFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->company().' '.fake()->unique()->numerify('###');
        $slug = Str::slug($name);

        return [
            'owner_id' => User::factory()->businessOwner(),
            'primary_category_id' => Category::factory(),
            'state_id' => State::factory(),
            'city_id' => function (array $attributes) {
                return City::factory()->create(['state_id' => $attributes['state_id']])->id;
            },
            'locality_id' => null,
            'name' => $name,
            'slug' => $slug,
            'tagline' => fake()->catchPhrase(),
            'description' => fake()->paragraph(),
            'primary_phone' => '+91'.fake()->numerify(fake()->randomElement(['6', '7', '8', '9']).'#########'),
            'secondary_phone' => null,
            'whatsapp_number' => '+91'.fake()->numerify(fake()->randomElement(['6', '7', '8', '9']).'#########'),
            'email' => fake()->companyEmail(),
            'website_url' => fake()->url(),
            'address_line_1' => fake()->streetAddress(),
            'address_line_2' => null,
            'landmark' => 'Near '.fake()->streetName(),
            'pincode' => fake()->numerify('4#####'),
            'latitude' => fake()->latitude(12.0, 28.0),
            'longitude' => fake()->longitude(72.0, 88.0),
            'gst_number' => null,
            'established_year' => fake()->numberBetween(1990, 2025),
            'business_hours' => [
                'mon_sat' => '09:30 AM - 08:30 PM',
                'sun' => 'Closed',
            ],
            'microsite_slug' => null,
            'microsite_settings' => null,
            'upi_id' => null,
            'upi_display_name' => null,
            'digital_card_enabled' => false,
            'status' => BusinessStatus::Published,
            'verification_status' => VerificationStatus::Unverified,
            'verified_at' => null,
            'is_featured' => false,
            'average_rating' => 0.00,
            'total_reviews' => 0,
            'views_count' => 0,
        ];
    }

    public function verified(): static
    {
        return $this->state(fn () => [
            'verification_status' => VerificationStatus::Verified,
            'verified_at' => now(),
        ]);
    }
}
