<?php

namespace App\Support;

use App\Models\Business;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * The Premium page extras an owner sets themselves, kept in businesses.microsite_settings.
 */
final class MicrositeExtras
{
    public const MAX_PHOTOS = 8;

    public const MAX_HIGHLIGHTS = 4;

    public const MAX_FAQS = 5;

    /** Page colours. White text is readable on every one of them. The CSS class is "t-{key}". */
    public const THEMES = [
        'blue' => 'Blue',
        'green' => 'Green',
        'maroon' => 'Maroon',
        'purple' => 'Purple',
        'teal' => 'Teal',
        'charcoal' => 'Charcoal',
    ];

    public const SOCIALS = ['instagram' => 'Instagram', 'facebook' => 'Facebook', 'youtube' => 'YouTube'];

    /**
     * @return array{theme: string, offer: ?array{title: string, details: ?string, ends_on: ?Carbon}, highlights: list<string>, faqs: list<array{question: string, answer: string}>, socials: array<string, string>, photos: list<array{path: string, url: string}>}
     */
    public static function for(Business $business): array
    {
        $settings = $business->microsite_settings ?? [];
        $offer = $settings['offer'] ?? null;
        $endsOn = isset($offer['ends_on']) ? Carbon::parse($offer['ends_on'], 'Asia/Kolkata')->endOfDay() : null;
        $theme = $settings['theme'] ?? 'blue';

        return [
            'theme' => isset(self::THEMES[$theme]) ? $theme : 'blue',
            // An offer disappears by itself after its last day in India.
            'offer' => ! empty($offer['title']) && ! $endsOn?->isPast()
                ? ['title' => $offer['title'], 'details' => $offer['details'] ?? null, 'ends_on' => $endsOn]
                : null,
            'highlights' => $settings['highlights'] ?? [],
            'faqs' => $settings['faqs'] ?? [],
            'socials' => $settings['socials'] ?? [],
            'photos' => array_map(
                fn (string $path) => ['path' => $path, 'url' => Storage::disk('public')->url($path)],
                $settings['photos'] ?? [],
            ),
        ];
    }
}
