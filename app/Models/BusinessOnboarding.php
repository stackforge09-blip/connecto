<?php

namespace App\Models;

use App\Enums\BusinessOnboardingStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessOnboarding extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'business_id', 'membership_plan_id', 'current_step', 'status',
        'payload', 'duplicate_signals', 'rejection_reason', 'submitted_at', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => BusinessOnboardingStatus::class,
            'payload' => 'array',
            'duplicate_signals' => 'array',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'current_step' => 'integer',
        ];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function business(): BelongsTo { return $this->belongsTo(Business::class); }
    public function membershipPlan(): BelongsTo { return $this->belongsTo(MembershipPlan::class); }

    public function isEditable(): bool
    {
        return in_array($this->status, [BusinessOnboardingStatus::Draft, BusinessOnboardingStatus::Rejected], true);
    }
}
