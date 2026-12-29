<?php

use App\Models\Business;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed(DatabaseSeeder::class));

it('suggests published businesses from the same city and category family only', function (): void {
    $business = Business::where('slug', 'dakshin-spice-kitchen-mumbai')->firstOrFail();
    $copy = function (string $name, array $changes = []) use ($business): void {
        $new = $business->replicate();
        $new->forceFill(array_merge(['name' => $name, 'slug' => str($name)->slug(), 'microsite_slug' => null], $changes))->save();
    };
    $other = Business::where('city_id', '!=', $business->city_id)->where('primary_category_id', '!=', $business->primary_category_id)->firstOrFail();
    $copy('Same Street Cafe');
    $copy('Corner Cafe');
    $copy('Faraway Cafe', ['city_id' => $other->city_id]);
    $copy('Unrelated Shop', ['primary_category_id' => $other->primary_category_id]);
    $copy('Hidden Cafe', ['status' => 'suspended']);

    // The copies have no paid plan, so they are free listings.
    $this->get('/business/same-street-cafe')->assertOk()
        ->assertSee('Similar businesses in')->assertSee('Corner Cafe')
        ->assertDontSee('Faraway Cafe')->assertDontSee('Unrelated Shop')->assertDontSee('Hidden Cafe');

    // A Premium page never points visitors at competitors.
    $this->get('/business/'.$business->slug)->assertOk()->assertDontSee('Similar businesses in')->assertDontSee('Corner Cafe');
});

it('keeps premium features off free listings', function (): void {
    $business = Business::where('slug', 'dakshin-spice-kitchen-mumbai')->firstOrFail();
    $free = $business->replicate()->forceFill(['name' => 'Plain Cafe', 'slug' => 'plain-cafe', 'microsite_slug' => null, 'microsite_settings' => ['offer' => ['title' => 'Old offer']]]);
    $free->save();

    $this->get('/business/plain-cafe')->assertOk()->assertSee('Is this your business?')
        ->assertDontSee('Send an inquiry')->assertDontSee('QR code to chat')->assertDontSee('Old offer')->assertDontSee('Save contact');
    $this->get('/business/'.$business->slug)->assertOk()->assertSee('Send an inquiry')->assertDontSee('Is this your business?');

    // The owner can start the upgrade from the listing screen.
    $owner = $free->owner;
    $this->actingAs($owner)->get(route('business.listings.show', $free))->assertOk()->assertSee('Upgrade to Premium');
    $this->actingAs($owner)->post(route('business.listings.membership.renew', $free))->assertRedirectContains('/business/payments/');
});

it('labels a category photo and drops the label once the business adds its own', function (): void {
    $business = Business::where('slug', 'dakshin-spice-kitchen-mumbai')->firstOrFail();
    $this->get('/business/'.$business->slug)->assertSee('Category photo.');

    $business->forceFill(['cover_image_path' => 'businesses/cover.webp'])->save();
    $this->get('/business/'.$business->slug)->assertOk()->assertSee('businesses/cover.webp')->assertDontSee('Category photo.');
});

it('does not repeat the city when the street line already has it', function (): void {
    $business = Business::with('city', 'state')->where('slug', 'dakshin-spice-kitchen-mumbai')->firstOrFail();
    $business->forceFill(['address_line_1' => 'Shop 1, '.$business->city->name.', '.$business->state->name])->save();

    $this->get('/business/'.$business->slug)->assertOk()
        ->assertDontSee($business->state->name.', '.$business->city->name);
});
