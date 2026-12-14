<?php

namespace App\Models;

use App\Enums\ModerationDecision;
use App\Enums\ModerationReason;
use App\Enums\ModerationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ModerationCase extends Model
{
    use HasFactory;

    protected $fillable = [
        'moderatable_type',
        'moderatable_id',
        'reported_by',
        'assigned_to',
        'reason',
        'description',
        'status',
        'decision',
        'decision_notes',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'reason' => ModerationReason::class,
            'status' => ModerationStatus::class,
            'decision' => ModerationDecision::class,
            'resolved_at' => 'datetime',
        ];
    }

    public function moderatable(): MorphTo
    {
        return $this->morphTo();
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function auditLogs(): MorphMany
    {
        return $this->morphMany(AuditLog::class, 'auditable');
    }

    public function scopeOpenQueue(Builder $query): Builder
    {
        return $query->whereIn('status', [
            ModerationStatus::Open,
            ModerationStatus::InReview,
            ModerationStatus::Escalated,
        ]);
    }

    public function scopeResolved(Builder $query): Builder
    {
        return $query->where('status', ModerationStatus::Resolved);
    }
}
