<?php

use App\Models\Business;
use App\Models\Category;
use App\Models\City;
use App\Models\Role;
use App\Models\State;
use App\Models\User;

test('mysql fulltext search finds published businesses by name and tagline', function () {
    $role = Role::query()->firstOrCreate(
        ['slug' => Role::BUSINESS_OWNER],
        ['name' => 'Business Owner', 'is_system' => true]
    );
    $owner = User::factory()->create(['role_id' => $role->id]);
    $state = State::factory()->create();
    $city = City::factory()->create(['state_id' => $state->id]);
    $category = Category::factory()->create();

    $ayurvedic = Business::factory()->create([
        'owner_id' => $owner->id,
        'primary_category_id' => $category->id,
        'state_id' => $state->id,
        'city_id' => $city->id,
        'name' => 'Annapurna Ayurvedic Clinic',
        'tagline' => 'Authentic Panchakarma and Herbal Care',
    ]);

    $tyre = Business::factory()->create([
        'owner_id' => $owner->id,
        'primary_category_id' => $category->id,
        'state_id' => $state->id,
        'city_id' => $city->id,
        'name' => 'Metro Tyre House',
        'tagline' => 'Wheel alignment and car tyres',
    ]);

    try {
        $results = Business::query()->searchFullText('Ayurvedic Panchakarma')->get();

        expect($results)->toHaveCount(1)
            ->and($results->first()->name)->toBe('Annapurna Ayurvedic Clinic');
    } finally {
        $ayurvedic->forceDelete();
        $tyre->forceDelete();
        $category->forceDelete();
        $city->delete();
        $state->delete();
        $owner->forceDelete();
        if ($role->wasRecentlyCreated) {
            $role->delete();
        }
    }
});
