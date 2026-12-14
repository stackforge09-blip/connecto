<?php

namespace App\Casts;

use App\Support\IndianPhone;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Normalizes Indian phone numbers to +91XXXXXXXXXX when persisted.
 *
 * @implements CastsAttributes<string|null, string|null>
 */
class IndianPhoneCast implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : (string) $value;
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        return IndianPhone::normalize((string) $value);
    }
}
