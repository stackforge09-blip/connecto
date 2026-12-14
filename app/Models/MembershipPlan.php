<?php

namespace App\Models;

use App\Casts\PaiseCast;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MembershipPlan extends Model
{
    use HasFactory;

    public const FREE_CODE = 'free';

    public const PREMIUM_ANNUAL_CODE = 'premium_annual';

    protected $fillable = [
        'code',
        'name',
        'slug',
        'description',
        'price_paise',
        'currency',
        'billing_cycle',
        'duration_days',
        'features',
        'is_paid',
        'is_default',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price_paise' => PaiseCast::class,
            'duration_days' => 'integer',
            'features' => 'array',
            'is_paid' => 'boolean',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopePaid(Builder $query): Builder
    {
        return $query->where('is_paid', true);
    }

    public function scopeFree(Builder $query): Builder
    {
        return $query->where('is_paid', false);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('price_paise');
    }

    public function supportsFeature(string $feature): bool
    {
        return (bool) ($this->features[$feature] ?? false);
    }

    public function formattedPrice(): string
    {
        return Money::formatInr((int) $this->price_paise);
    }
}
