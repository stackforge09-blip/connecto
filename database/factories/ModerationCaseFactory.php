<?php

namespace Database\Factories;

use App\Enums\ModerationDecision;
use App\Enums\ModerationReason;
use App\Enums\ModerationStatus;
use App\Models\Business;
use App\Models\ModerationCase;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ModerationCase>
 */
class ModerationCaseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'moderatable_type' => Business::class,
            'moderatable_id' => Business::factory(),
            'reported_by' => User::factory()->publicVisitor(),
            'assigned_to' => null,
            'reason' => ModerationReason::VerificationAudit,
            'description' => fake()->sentence(),
            'status' => ModerationStatus::Open,
            'decision' => ModerationDecision::None,
            'decision_notes' => null,
            'resolved_at' => null,
        ];
    }
}
