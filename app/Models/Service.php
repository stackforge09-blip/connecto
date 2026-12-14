<?php

namespace App\Models;

use App\Casts\PaiseCast;
use App\Enums\ServicePriceType;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Service extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'business_id',
        'category_id',
        'name',
        'slug',
        'short_description',
        'description',
        'image_path',
        'thumbnail_path',
        'price_paise',
        'price_type',
        'currency',
        'duration_minutes',
        'is_available',
        'is_featured',
        'sort_order',
    ];

    protected function casts(): array
        {
        return [
            'price_paise' => PaiseCast::class,
            'price_type' => ServicePriceType::class,
            'duration_minutes' => 'integer',
            'is_available' => 'boolean',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function inquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class);
    }

    public function moderationCases(): MorphMany
    {
        return $this->morphMany(ModerationCase::class, 'moderatable');
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('is_available', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    public function formattedPrice(): string
    {
        if ($this->price_type === ServicePriceType::OnRequest || $this->price_paise === null) {
            return 'Price on request';
        }

        $formatted = Money::formatInr((int) $this->price_paise);

        return match ($this->price_type) {
            ServicePriceType::StartingFrom => "From {$formatted}",
            ServicePriceType::Hourly => "{$formatted}/hr",
            default => $formatted,
        };
    }
}
