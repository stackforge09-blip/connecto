<?php

namespace App\Support;

final class GeoDistance
{
    private const EARTH_RADIUS_KM = 6371.0;

    /**
     * Validate latitude and longitude bounds.
     */
    public static function isValidCoordinates(mixed $latitude, mixed $longitude): bool
    {
        if (! is_numeric($latitude) || ! is_numeric($longitude)) {
            return false;
        }

        $lat = (float) $latitude;
        $lng = (float) $longitude;

        return $lat >= -90.0 && $lat <= 90.0 && $lng >= -180.0 && $lng <= 180.0;
    }

    /**
     * Compute a fast bounding box [minLat, maxLat, minLng, maxLng] for MySQL index prefiltering.
     *
     * @return array{min_lat: float, max_lat: float, min_lng: float, max_lng: float}
     */
    public static function boundingBox(float $latitude, float $longitude, float $radiusKm): array
    {
        $radiusKm = max(1.0, min($radiusKm, 250.0));
        $latDelta = rad2deg($radiusKm / self::EARTH_RADIUS_KM);
        $cosLat = max(0.01, cos(deg2rad($latitude)));
        $lngDelta = rad2deg($radiusKm / (self::EARTH_RADIUS_KM * $cosLat));

        return [
            'min_lat' => max(-90.0, $latitude - $latDelta),
            'max_lat' => min(90.0, $latitude + $latDelta),
            'min_lng' => max(-180.0, $longitude - $lngDelta),
            'max_lng' => min(180.0, $longitude + $lngDelta),
        ];
    }

    /**
     * Format distance safely as a coarse human-readable label without exposing raw user coordinates.
     */
    public static function formatCoarseDistance(?float $distanceKm): ?string
    {
        if ($distanceKm === null) {
            return null;
        }

        if ($distanceKm < 1.0) {
            return 'Within 1 km';
        }

        return number_format($distanceKm, 1).' km away';
    }
}
