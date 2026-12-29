<?php

use App\Enums\BusinessStatus;
use App\Models\Business;
use App\Models\Category;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('homepage renders all required discovery sections with seeded dataset', function () {
    $this->seed(DatabaseSeeder::class);

    $response = $this->get('/');

    $response->assertStatus(200)
        ->assertSee('Popular Categories')
        ->assertSee('Featured Businesses')
        ->assertSee('Popular Cities in India')
        ->assertSee('Popular Services')
        ->assertSee('Premium Business Listings')
        ->assertSee('Recently Added Businesses')
        ->assertSee('From search to phone call in three steps')
        ->assertSee('Register Your Business')
        ->assertSee('Dakshin Spice Kitchen')
        ->assertSee('SmileCraft Dental &amp; Implant Studio', false);
});

test('homepage needs section lists published businesses from the whole category tree', function () {
    $this->seed(DatabaseSeeder::class);
    $dosa = Business::query()->where('slug', 'dakshin-spice-kitchen-mumbai')->firstOrFail();
    $dosa->forceFill(['average_rating' => 5])->save();

    // Filed two levels below Restaurants & Food, and still first in its list.
    $needs = $this->get('/')->assertOk()->assertSee('on your list today?')->viewData('needs');
    $eat = $needs->firstWhere('title', 'Somewhere good to eat');
    expect($eat['businesses']->first()->id)->toBe($dosa->id);

    $dosa->forceFill(['status' => BusinessStatus::Suspended])->save();
    $eat = $this->get('/')->assertOk()->viewData('needs')->firstWhere('title', 'Somewhere good to eat');
    expect($eat === null || ! $eat['businesses']->contains('id', $dosa->id))->toBeTrue();
});

test('unlimited category hierarchy resolves ancestors and descendant listings on category pages', function () {
    $this->seed(DatabaseSeeder::class);

    // 3-level hierarchy: Restaurants & Food -> Indian Restaurants -> South Indian Restaurants
    $root = Category::query()->where('slug', 'restaurants-food')->firstOrFail();
    $child = Category::query()->where('slug', 'indian-restaurants')->firstOrFail();
    $grandchild = Category::query()->where('slug', 'south-indian-restaurants')->firstOrFail();

    // Create a 4th-level category to prove unlimited parent_id depth
    $greatGrandchild = Category::create([
        'parent_id' => $grandchild->id,
        'name' => 'Udupi Vegetarian',
        'slug' => 'udupi-vegetarian',
        'description' => 'Udupi specialty dining.',
        'is_active' => true,
        'sort_order' => 1,
    ]);

    expect($greatGrandchild->ancestors()->pluck('slug')->all())->toBe([
        'restaurants-food',
        'indian-restaurants',
        'south-indian-restaurants',
    ]);

    expect($root->descendantIds())->toContain($child->id, $grandchild->id, $greatGrandchild->id);

    // Visiting root category /category/restaurants-food includes grandchild Dakshin Spice Kitchen
    $this->get('/category/restaurants-food')
        ->assertStatus(200)
        ->assertSee('Indian Restaurants')
        ->assertSee('Dakshin Spice Kitchen');

    // Visiting grandchild shows breadcrumb hierarchy back to root
    $this->get('/category/south-indian-restaurants')
        ->assertStatus(200)
        ->assertSee('Restaurants &amp; Food', false)
        ->assertSee('Indian Restaurants')
        ->assertSee('Udupi Vegetarian')
        ->assertSee('Dakshin Spice Kitchen');
});
