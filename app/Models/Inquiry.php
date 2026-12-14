<?php

namespace App\Models;

use App\Casts\IndianPhoneCast;
use App\Enums\InquirySource;
use App\Enums\InquiryStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Inquiry extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'business_id',
        'user_id',
        'product_id',
        'service_id',
        'sender_name',
        'sender_phone',
        'sender_email',
        'subject',
        'message',
        'preferred_contact_method',
        'consent_at',
        'source',
        'contact_type',
        'source_url',
        'referrer_url',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_term',
        'utm_content',
        'status',
        'owner_notes',
        'responded_at',
        'ip_address',
        'duplicate_fingerprint',
        'duplicate_of_id',
        'is_duplicate',
    ];

    protected function casts(): array
    {
        return [
            'sender_phone' => IndianPhoneCast::class,
            'source' => InquirySource::class,
            'status' => InquiryStatus::class,
            'responded_at' => 'datetime',
            'consent_at' => 'datetime',
            'is_duplicate' => 'boolean',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function moderationCases(): MorphMany
    {
        return $this->morphMany(ModerationCase::class, 'moderatable');
    }

    public function duplicateOf(): BelongsTo { return $this->belongsTo(self::class, 'duplicate_of_id'); }
    public function duplicates() { return $this->hasMany(self::class, 'duplicate_of_id'); }

    public function scopePendingResponse(Builder $query): Builder
    {
        return $query->whereIn('status', [InquiryStatus::New, InquiryStatus::Contacted]);
    }

    public function scopeForBusiness(Builder $query, int|Business $business): Builder
    {
        $businessId = $business instanceof Business ? $business->id : $business;

        return $query->where('business_id', $businessId);
    }

    public function scopeRecent(Builder $query): Builder
    {
        return $query->orderByDesc('created_at');
    }
}
