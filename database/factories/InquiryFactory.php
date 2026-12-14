<?php

namespace Database\Factories;

use App\Enums\InquirySource;
use App\Enums\InquiryStatus;
use App\Models\Business;
use App\Models\Inquiry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Inquiry>
 */
class InquiryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'business_id' => Business::factory(),
            'user_id' => null,
            'product_id' => null,
            'service_id' => null,
            'sender_name' => fake()->name(),
            'sender_phone' => '+91'.fake()->numerify(fake()->randomElement(['6', '7', '8', '9']).'#########'),
            'sender_email' => fake()->safeEmail(),
            'subject' => 'Quote request for local service',
            'message' => fake()->paragraph(),
            'source' => InquirySource::Directory,
            'status' => InquiryStatus::New,
            'owner_notes' => null,
            'responded_at' => null,
            'ip_address' => fake()->ipv4(),
        ];
    }
}
