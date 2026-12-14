<?php

namespace Database\Factories;

use App\Enums\BusinessVerificationStatus;
use App\Enums\VerificationDocumentType;
use App\Models\Business;
use App\Models\BusinessVerification;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BusinessVerification>
 */
class BusinessVerificationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'business_id' => Business::factory(),
            'submitted_by' => User::factory()->businessOwner(),
            'reviewed_by' => null,
            'document_type' => VerificationDocumentType::UdyamAadhaar,
            'document_number' => 'UDYAM-MH-01-'.fake()->numerify('#######'),
            'document_path' => 'verifications/sample-doc.pdf',
            'status' => BusinessVerificationStatus::Pending,
            'reviewer_notes' => null,
            'rejection_reason' => null,
            'submitted_at' => now(),
            'reviewed_at' => null,
            'expires_at' => null,
        ];
    }
}
