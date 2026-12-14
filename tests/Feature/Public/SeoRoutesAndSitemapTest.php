<?php

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('seo city, city-category, and business detail pages render canonical tags and structured data', function () {
    $this->seed(DatabaseSeeder::class);

    $this->get('/maharashtra/mumbai')
        ->assertStatus(200)
        ->assertSee('<link rel="canonical" href="'.route('location.city', ['state' => 'maharashtra', 'city' => 'mumbai']).'">', false)
        ->assertSee('Best Local Businesses in Mumbai, Maharashtra')
        ->assertSee('Dakshin Spice Kitchen');

    $this->get('/maharashtra/mumbai/restaurants-food')
        ->assertStatus(200)
        ->assertSee('Restaurants &amp; Food in Mumbai, Maharashtra', false)
        ->assertSee('Dakshin Spice Kitchen');

    $this->get('/business/dakshin-spice-kitchen-mumbai')
        ->assertStatus(200)
        ->assertSee('"@type":"LocalBusiness"', false)
        ->assertSee('Dakshin Spice Kitchen')
        ->assertSee('Corporate Tiffin Catering')
        ->assertSee('Filter Coffee Powder 500g')
        ->assertSee('dakshin-spice-kitchen@okicici');

    // Reserved auth/admin/account routes are never shadowed by /{state}/{city}
    $this->get('/login')->assertStatus(200)->assertSee('Welcome back');
    $this->get('/register')->assertStatus(200)->assertSee('Create your HelpConnect Account');
    $this->get('/account/profile')->assertRedirect(route('login'));
});

test('xml sitemap returns valid xml with categories, cities, and published businesses', function () {
    $this->seed(DatabaseSeeder::class);

    $response = $this->get('/sitemap.xml');

    $response->assertStatus(200)
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', false)
        ->assertSee(route('category.show', 'restaurants-food'), false)
        ->assertSee(route('location.city', ['state' => 'maharashtra', 'city' => 'mumbai']), false)
        ->assertSee(route('business.public.show', 'dakshin-spice-kitchen-mumbai'), false);
});
