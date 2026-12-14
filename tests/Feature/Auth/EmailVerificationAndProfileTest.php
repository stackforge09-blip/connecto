<?php

use App\Enums\UserStatus;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

test('unverified users are blocked from dashboards until email verification link is clicked', function () {
    Notification::fake();

    $owner = User::factory()->businessOwner()->unverified()->create();

    $this->actingAs($owner)
        ->get('/business/dashboard')
        ->assertRedirect(route('verification.notice'));

    $this->actingAs($owner)
        ->post('/email/verification-notification')
        ->assertSessionHas('status');

    Notification::assertSentTo($owner, VerifyEmail::class);

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $owner->id, 'hash' => sha1($owner->getEmailForVerification())]
    );

    $this->actingAs($owner)
        ->get($verificationUrl)
        ->assertRedirect(route('business.dashboard'));

    expect($owner->fresh()->hasVerifiedEmail())->toBeTrue()
        ->and(AuditLog::query()->forEvent('auth.email_verified')->where('actor_id', $owner->id)->exists())->toBeTrue();

    $this->actingAs($owner->fresh())
        ->get('/business/dashboard')
        ->assertStatus(200);
});

test('user can manage profile, change password, reset verification on email change, and deactivate account', function () {
    Notification::fake();

    $visitor = User::factory()->publicVisitor()->create([
        'name' => 'Ananya Old',
        'email' => 'ananya.old@helpconnect.in',
        'phone' => '+919811223344',
        'password' => Hash::make('CurrentPass@1'),
    ]);

    $this->actingAs($visitor)
        ->get('/account/profile')
        ->assertStatus(200)
        ->assertSee('Account Profile');

    $this->actingAs($visitor)
        ->patch('/account/profile', [
            'name' => 'Ananya Sharma',
            'email' => 'ananya.new@helpconnect.in',
            'phone' => '9811223355',
        ])
        ->assertSessionHas('status');

    $visitor->refresh();
    expect($visitor->name)->toBe('Ananya Sharma')
        ->and($visitor->email)->toBe('ananya.new@helpconnect.in')
        ->and($visitor->phone)->toBe('+919811223355')
        ->and($visitor->hasVerifiedEmail())->toBeFalse();

    Notification::assertSentTo($visitor, VerifyEmail::class);

    $this->actingAs($visitor)
        ->put('/account/profile/password', [
            'current_password' => 'CurrentPass@1',
            'password' => 'UpdatedPass@2026',
            'password_confirmation' => 'UpdatedPass@2026',
        ])
        ->assertSessionHas('status');

    expect(Hash::check('UpdatedPass@2026', $visitor->fresh()->password))->toBeTrue();

    $this->actingAs($visitor->fresh())
        ->post('/account/profile/deactivate')
        ->assertRedirect(route('login'));

    $this->assertGuest();
    expect($visitor->fresh()->status)->toBe(UserStatus::Inactive)
        ->and($visitor->fresh()->deactivated_at)->not->toBeNull()
        ->and(AuditLog::query()->forEvent('account.deactivated')->where('actor_id', $visitor->id)->exists())->toBeTrue();
});
