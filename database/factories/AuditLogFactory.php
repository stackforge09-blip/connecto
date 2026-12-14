<?php

namespace Database\Factories;

use App\Models\AuditLog;
use App\Models\Business;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'actor_id' => User::factory(),
            'event' => 'business.updated',
            'auditable_type' => Business::class,
            'auditable_id' => Business::factory(),
            'old_values' => ['status' => 'draft'],
            'new_values' => ['status' => 'published'],
            'metadata' => ['source' => 'system'],
            'ip_address' => fake()->ipv4(),
            'user_agent' => 'HelpConnectTestAgent/1.0',
            'created_at' => now(),
        ];
    }
}
