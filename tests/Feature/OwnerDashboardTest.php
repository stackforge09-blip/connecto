<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('owner dashboard finds listings by name and status', function () {
    $this->seed(DatabaseSeeder::class);
    $owner = User::query()->whereHas('businesses', fn ($query) => $query->where('name', 'Dakshin Spice Kitchen'))->firstOrFail();

    $this->actingAs($owner)->get('/business/dashboard?q=Dakshin')
        ->assertOk()
        ->assertSee('Dakshin Spice Kitchen')
        ->assertDontSee('SmileCraft Dental');

    $this->actingAs($owner)->get('/business/dashboard?q=Dakshin&status=suspended')
        ->assertOk()
        ->assertSee('No businesses match')
        ->assertDontSee('Dakshin Spice Kitchen');

    $this->actingAs($owner)->get('/business/dashboard?q=%25')
        ->assertOk()
        ->assertSee('No businesses match');
});
