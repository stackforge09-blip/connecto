<?php

namespace App\Models;

use App\Enums\BusinessVerificationStatus;
use App\Enums\VerificationDocumentType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class BusinessVerification extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'submitted_by',
        'reviewed_by',
        'document_type',
        'document_number',
        'document_path',
        'status',
        'reviewer_notes',
        'rejection_reason',
        'submitted_at',
        'reviewed_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'document_type' => VerificationDocumentType::class,
            'status' => BusinessVerificationStatus::class,
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function auditLogs(): MorphMany
    {
        return $this->morphMany(AuditLog::class, 'auditable');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->whereIn('status', [
            BusinessVerificationStatus::Pending,
            BusinessVerificationStatus::UnderReview,
        ]);
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', BusinessVerificationStatus::Approved);
    }
}
