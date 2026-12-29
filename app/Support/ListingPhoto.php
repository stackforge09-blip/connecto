<?php

namespace App\Support;

use App\Models\Business;
use Illuminate\Support\Facades\Storage;

/**
 * Picks the photo shown for a business or category.
 *
 * Stock sets are keyed by category icon because subcategories share their
 * parent's icon, so no extra query is needed to find the parent.
 */
final class ListingPhoto
{
    /** @var array<string, array{string, int}> icon => [file prefix, number of photos] */
    private const STOCK = [
        'bi-cup-hot' => ['food', 5],
        'bi-heart-pulse' => ['health', 4],
        'bi-tools' => ['repair', 3],
        'bi-car-front' => ['auto', 3],
        'bi-stars' => ['beauty', 3],
        'bi-mortarboard' => ['education', 4],
        'bi-laptop' => ['electronics', 3],
        'bi-briefcase' => ['finance', 3],
        'bi-building' => ['property', 3],
        'bi-bag' => ['retail', 5],
    ];

    /** Subcategories where only one photo of the parent's set really fits. */
    private const EXACT = [
        'dental-clinics' => 'health-1',
        'orthodontics-braces' => 'health-1',
        'south-indian-restaurants' => 'food-1',
        'cafes-bakeries' => 'food-4',
        'ac-repair-servicing' => 'repair-1',
        'clothing-boutiques' => 'retail-1',
        'preschools-daycare' => 'education-3',
        'interior-designers' => 'property-1',
    ];

    /** The owner's own cover or logo, or null when nothing has been uploaded. */
    public static function uploaded(Business $business): ?string
    {
        $path = $business->cover_image_path ?: $business->logo_path;

        return $path ? Storage::url($path) : null;
    }

    public static function forBusiness(Business $business): ?string
    {
        // Seeding by id keeps each listing's photo stable while neighbours differ.
        return self::uploaded($business) ?? self::stock(
            $business->primaryCategory?->icon_class,
            (int) $business->id,
            $business->primaryCategory?->slug,
        );
    }

    public static function stock(?string $icon, int $seed = 0, ?string $slug = null): ?string
    {
        if (isset(self::EXACT[$slug])) {
            return asset('images/site/'.self::EXACT[$slug].'.webp');
        }

        if (! isset(self::STOCK[$icon])) {
            return null;
        }

        [$prefix, $count] = self::STOCK[$icon];

        return asset('images/site/'.$prefix.'-'.($seed % $count + 1).'.webp');
    }
}
