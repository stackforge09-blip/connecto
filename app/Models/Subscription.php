<?php

namespace App\Models;

use App\Casts\PaiseCast;
use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Subscription extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'membership_plan_id',
        'status',
        'active_business_id',
        'amount_paise',
        'currency',
        'starts_at',
        'ends_at',
        'activated_at',
        'cancelled_at',
        'cancellation_reason',
        'auto_renew',
        'billing_mode',
        'gateway_subscription_id',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'status' => SubscriptionStatus::class,
            'active_business_id' => 'integer',
            'amount_paise' => PaiseCast::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'activated_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'auto_renew' => 'boolean',
            'metadata' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Subscription $subscription) {
            if ($subscription->status === SubscriptionStatus::Active) {
                $subscription->active_business_id = $subscription->business_id;

                $plan = $subscription->membershipPlan ?? MembershipPlan::find($subscription->membership_plan_id);
                if (! $plan) {
                    throw new DomainException('Subscription requires a valid membership plan.');
                }

                if ($plan->is_paid && ! $subscription->hasVerifiedPayment()) {
                    throw new DomainException('A paid subscription cannot be activated without a verified captured payment.');
                }
            } else {
                $subscription->active_business_id = null;
            }
        });
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function membershipPlan(): BelongsTo
    {
        return $this->belongsTo(MembershipPlan::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function auditLogs(): MorphMany
    {
        return $this->morphMany(AuditLog::class, 'auditable');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', SubscriptionStatus::Active)
            ->whereNotNull('active_business_id');
    }

    public function scopeValidNow(Builder $query): Builder
    {
        return $query->active()
            ->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }

    public function scopeWithStatus(Builder $query, SubscriptionStatus $status): Builder
    {
        return $query->where('status', $status);
    }

    public function hasVerifiedPayment(): bool
    {
        if (! $this->exists) {
            return false;
        }

        return $this->payments()
            ->where('status', PaymentStatus::Captured)
            ->where('is_verified', true)
            ->whereNotNull('verified_at')
            ->where('total_paise', '>=', (int) $this->amount_paise)
            ->exists();
    }

    public function isCurrentlyValid(): bool
    {
        if ($this->status !== SubscriptionStatus::Active || $this->active_business_id !== $this->business_id) {
            return false;
        }

        $now = now();
        if ($this->starts_at && $this->starts_at->isAfter($now)) {
            return false;
        }

        if ($this->ends_at && $this->ends_at->lte($now)) {
            return false;
        }

        return true;
    }
}
