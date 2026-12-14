<?php

namespace App\Models;

use App\Casts\PaiseCast;
use App\Enums\PaymentStatus;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'subscription_id',
        'user_id',
        'gateway',
        'gateway_order_id',
        'gateway_payment_id',
        'gateway_signature',
        'idempotency_key',
        'amount_paise',
        'tax_paise',
        'total_paise',
        'currency',
        'status',
        'payment_method',
        'upi_vpa',
        'is_verified',
        'verified_at',
        'paid_at',
        'failure_code',
        'failure_reason',
        'gateway_payload',
    ];

    protected function casts(): array
    {
        return [
            'amount_paise' => PaiseCast::class,
            'tax_paise' => PaiseCast::class,
            'total_paise' => PaiseCast::class,
            'status' => PaymentStatus::class,
            'is_verified' => 'boolean',
            'verified_at' => 'datetime',
            'paid_at' => 'datetime',
            'gateway_payload' => 'array',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function auditLogs(): MorphMany
    {
        return $this->morphMany(AuditLog::class, 'auditable');
    }

    public function scopeVerifiedCaptured(Builder $query): Builder
    {
        return $query->where('status', PaymentStatus::Captured)
            ->where('is_verified', true)
            ->whereNotNull('verified_at');
    }

    public function scopeFailed(Builder $query): Builder
    {
        return $query->where('status', PaymentStatus::Failed);
    }

    public function isVerifiedSuccess(): bool
    {
        return $this->status === PaymentStatus::Captured
            && $this->is_verified === true
            && $this->verified_at !== null;
    }

    public function formattedTotal(): string
    {
        return Money::formatInr((int) $this->total_paise);
    }
}
