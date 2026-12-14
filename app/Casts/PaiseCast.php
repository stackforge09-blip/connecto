<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Ensures monetary values are stored strictly as non-negative integer paise.
 *
 * @implements CastsAttributes<int|null, int|string|null>
 */
class PaiseCast implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?int
    {
        return $value === null ? null : (int) $value;
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?int
    {
        if ($value === null) {
            return null;
        }

        if (is_float($value) || (is_string($value) && str_contains($value, '.'))) {
            throw new InvalidArgumentException("Attribute [{$key}] must be provided in integer paise, not decimal rupees.");
        }

        $intValue = (int) $value;
        if ($intValue < 0) {
            throw new InvalidArgumentException("Attribute [{$key}] cannot be negative paise.");
        }

        return $intValue;
    }
}
