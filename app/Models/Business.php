<?php

namespace App\Models;

use App\Casts\IndianPhoneCast;
use App\Enums\BusinessStatus;
use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\VerificationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Business extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'owner_id',
        'primary_category_id',
        'state_id',
        'city_id',
        'locality_id',
        'name',
        'slug',
        'tagline',
        'description',
        'primary_phone',
        'secondary_phone',
        'whatsapp_number',
        'email',
        'website_url',
        'logo_path',
        'cover_image_path',
        'address_line_1',
        'address_line_2',
        'landmark',
        'pincode',
        'latitude',
        'longitude',
        'gst_number',
        'established_year',
        'business_hours',
        'microsite_slug',
        'microsite_settings',
        'upi_id',
        'upi_display_name',
        'digital_card_enabled',
        'status',
        'verification_status',
        'verified_at',
        'is_featured',
        'average_rating',
        'total_reviews',
        'views_count',
    ];

    protected function casts(): array
    {
        return [
            'primary_phone' => IndianPhoneCast::class,
            'secondary_phone' => IndianPhoneCast::class,
            'whatsapp_number' => IndianPhoneCast::class,
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'established_year' => 'integer',
            'business_hours' => 'array',
            'microsite_settings' => 'array',
            'digital_card_enabled' => 'boolean',
            'status' => BusinessStatus::class,
            'verification_status' => VerificationStatus::class,
            'verified_at' => 'datetime',
            'is_featured' => 'boolean',
            'average_rating' => 'decimal:2',
            'total_reviews' => 'integer',
            'views_count' => 'integer',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function onboarding(): HasOne
    {
        return $this->hasOne(BusinessOnboarding::class);
    }

    public function primaryCategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'primary_category_id');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'business_category')
            ->withPivot('is_primary')
            ->withTimestamps();
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function locality(): BelongsTo
    {
        return $this->belongsTo(Locality::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function activeSubscription(): HasOne
    {
        return $this->hasOne(Subscription::class, 'active_business_id', 'id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    public function qrCodes(): HasMany
    {
        return $this->hasMany(QrCode::class);
    }

    public function inquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class);
    }

      public function contactEvents(): HasMany
      {
          return $this->hasMany(ContactEvent::class);
      }

    public function verifications(): HasMany
    {
        return $this->hasMany(BusinessVerification::class);
    }

    public function moderationCases(): MorphMany
    {
        return $this->morphMany(ModerationCase::class, 'moderatable');
    }

    public function auditLogs(): MorphMany
    {
        return $this->morphMany(AuditLog::class, 'auditable');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', BusinessStatus::Published);
    }

    public function scopeVerified(Builder $query): Builder
    {
        return $query->where('verification_status', VerificationStatus::Verified);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function scopeInCity(Builder $query, int|City $city): Builder
    {
        $cityId = $city instanceof City ? $city->id : $city;

        return $query->where('city_id', $cityId);
    }

    public function scopeInCategory(Builder $query, int|Category $category): Builder
    {
        $categoryId = $category instanceof Category ? $category->id : $category;

        return $query->where(function (Builder $subQuery) use ($categoryId) {
            $subQuery->where('primary_category_id', $categoryId)
                ->orWhereHas('categories', fn (Builder $catQuery) => $catQuery->where('categories.id', $categoryId));
        });
    }

    public function scopeSearchFullText(Builder $query, string $term): Builder
    {
        return $query->whereFullText(['name', 'tagline', 'description'], $term);
    }

    /**
     * Restrict to businesses that hold an active, unexpired paid subscription backed by a verified captured payment.
     */
    public function scopeWithValidPaidPremium(Builder $query): Builder
    {
        return $query->whereExists(function ($subQuery) {
            $subQuery->selectRaw('1')
                ->from('subscriptions')
                ->join('membership_plans', 'membership_plans.id', '=', 'subscriptions.membership_plan_id')
                ->whereColumn('subscriptions.active_business_id', 'businesses.id')
                ->where('subscriptions.status', SubscriptionStatus::Active->value)
                ->where('membership_plans.is_paid', true)
                ->where(function ($dateQuery) {
                    $dateQuery->whereNull('subscriptions.ends_at')
                        ->orWhere('subscriptions.ends_at', '>', now());
                })
                ->whereExists(function ($payQuery) {
                    $payQuery->selectRaw('1')
                        ->from('payments')
                        ->whereColumn('payments.subscription_id', 'subscriptions.id')
                        ->where('payments.status', PaymentStatus::Captured->value)
                        ->where('payments.is_verified', true)
                        ->whereNotNull('payments.verified_at');
                });
        });
    }

    /**
     * Determine whether the business currently holds a valid active entitlement,
     * and if paid, has a verified captured payment backing it.
     */
    public function hasValidPaidEntitlement(): bool
    {
        $subscription = $this->relationLoaded('activeSubscription')
            ? $this->getRelation('activeSubscription')
            : $this->activeSubscription()->with(['membershipPlan', 'payments'])->first();

        if (! $subscription || ! $subscription->isCurrentlyValid()) {
            return false;
        }

        $plan = $subscription->relationLoaded('membershipPlan')
            ? $subscription->getRelation('membershipPlan')
            : $subscription->membershipPlan()->first();

        if (! $plan || ! $plan->is_paid) {
            return false;
        }

        if ($subscription->relationLoaded('payments')) {
            return $subscription->getRelation('payments')->contains(
                fn (Payment $payment) => $payment->isVerifiedSuccess()
            );
        }

        return $subscription->hasVerifiedPayment();
    }

    /**
     * Check whether the business is entitled to use a specific platform feature.
     */
    public function hasFeature(string $feature): bool
    {
        $subscription = $this->relationLoaded('activeSubscription')
            ? $this->getRelation('activeSubscription')
            : $this->activeSubscription()->with(['membershipPlan', 'payments'])->first();

        if (! $subscription || ! $subscription->isCurrentlyValid()) {
            return false;
        }

        $plan = $subscription->relationLoaded('membershipPlan')
            ? $subscription->getRelation('membershipPlan')
            : $subscription->membershipPlan()->first();

        if (! $plan || ! $plan->supportsFeature($feature)) {
            return false;
        }

        if ($plan->is_paid) {
            if ($subscription->relationLoaded('payments')) {
                return $subscription->getRelation('payments')->contains(
                    fn (Payment $payment) => $payment->isVerifiedSuccess()
                );
            }

            return $subscription->hasVerifiedPayment();
        }

        return true;
    }
}
