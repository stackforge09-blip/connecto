<?php

namespace Database\Factories;

use App\Models\PlatformSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlatformSetting>
 */
class PlatformSettingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'group' => 'general',
            'key' => 'setting.'.fake()->unique()->slug(2),
            'value' => fake()->word(),
            'value_type' => 'string',
            'description' => fake()->sentence(),
            'is_public' => true,
            'updated_by' => null,
        ];
    }
}
