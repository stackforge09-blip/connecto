<?php

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

uses(RefreshDatabase::class);

test('registration page renders and registers business owner with valid indian mobile and strong password', function () {
    Notification::fake();
    Role::factory()->businessOwner()->create();
    Role::factory()->publicVisitor()->create();

    $this->get('/register')->assertStatus(200)->assertSee('Create your HelpConnect Account');

    $response = $this->post('/register', [
        'name' => 'Vikram Patel',
        'email' => 'vikram@example.in',
        'phone' => '09876543210',
        'role' => Role::BUSINESS_OWNER,
        'password' => 'StrongPass@2026',
        'password_confirmation' => 'StrongPass@2026',
    ]);

    $response->assertRedirect(route('verification.notice'));
    $this->assertAuthenticated();

    $user = User::query()->where('email', 'vikram@example.in')->firstOrFail();
    expect($user->phone)->toBe('+919876543210')
        ->and($user->isBusinessOwner())->toBeTrue()
        ->and($user->hasVerifiedEmail())->toBeFalse()
        ->and(AuditLog::query()->forEvent('auth.registered')->where('actor_id', $user->id)->exists())->toBeTrue();

    Notification::assertSentTo($user, VerifyEmail::class);
});

test('registration rejects super_admin role, invalid indian mobile numbers, and weak passwords', function () {
    Role::factory()->superAdmin()->create();
    Role::factory()->publicVisitor()->create();

    $this->post('/register', [
        'name' => 'Bad Actor',
        'email' => 'bad@example.in',
        'phone' => '5123456789',
        'role' => Role::SUPER_ADMIN,
        'password' => 'weakpass',
        'password_confirmation' => 'weakpass',
    ])->assertSessionHasErrors(['phone', 'role', 'password']);

    $this->assertGuest();
});

test('user can login, regenerate session, and logout with session invalidation', function () {
    $user = User::factory()->businessOwner()->create([
        'email' => 'owner.login@helpconnect.in',
        'password' => Hash::make('SecurePass@99'),
    ]);

    $this->get('/login')->assertStatus(200)->assertSee('Welcome back');

    $oldSessionId = session()->getId();

    $response = $this->post('/login', [
        'email' => 'owner.login@helpconnect.in',
        'password' => 'SecurePass@99',
    ]);

    $response->assertRedirect(route('business.dashboard'));
    $this->assertAuthenticatedAs($user);
    expect(session()->getId())->not->toBe($oldSessionId)
        ->and($user->fresh()->last_login_at)->not->toBeNull()
        ->and(AuditLog::query()->forEvent('auth.login_succeeded')->where('actor_id', $user->id)->exists())->toBeTrue();

    $activeSessionId = session()->getId();
    $logoutResponse = $this->post('/logout');

    $logoutResponse->assertRedirect(route('login'));
    $this->assertGuest();
    expect(session()->getId())->not->toBe($activeSessionId)
        ->and(AuditLog::query()->forEvent('auth.logout')->where('actor_id', $user->id)->exists())->toBeTrue();
});

test('failed login is recorded in audit logs', function () {
    $user = User::factory()->publicVisitor()->create([
        'email' => 'visitor.fail@helpconnect.in',
        'password' => Hash::make('CorrectPass@1'),
    ]);

    $this->post('/login', [
        'email' => 'visitor.fail@helpconnect.in',
        'password' => 'WrongPass@1',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
    expect(AuditLog::query()->forEvent('auth.login_failed')->where('auditable_id', $user->id)->exists())->toBeTrue();
});

test('password reset flow sends link and updates password securely', function () {
    Notification::fake();

    $user = User::factory()->publicVisitor()->create([
        'email' => 'reset.me@helpconnect.in',
        'password' => Hash::make('OldPass@123'),
    ]);

    $this->get('/forgot-password')->assertStatus(200);

    $this->post('/forgot-password', [
        'email' => 'reset.me@helpconnect.in',
    ])->assertSessionHas('status');

    Notification::assertSentTo($user, ResetPassword::class);

    $token = Password::broker()->createToken($user);

    $this->get("/reset-password/{$token}?email=reset.me@helpconnect.in")->assertStatus(200);

    $this->post('/reset-password', [
        'token' => $token,
        'email' => 'reset.me@helpconnect.in',
        'password' => 'NewStrongPass@2026',
        'password_confirmation' => 'NewStrongPass@2026',
    ])->assertRedirect(route('login'));

    expect(Hash::check('NewStrongPass@2026', $user->fresh()->password))->toBeTrue()
        ->and(AuditLog::query()->forEvent('auth.password_reset_completed')->where('actor_id', $user->id)->exists())->toBeTrue();
});

test('login and registration endpoints enforce rate limiting', function () {
    User::factory()->publicVisitor()->create([
        'email' => 'ratelimit@helpconnect.in',
        'password' => Hash::make('StrongPass@1'),
    ]);

    for ($i = 0; $i < 5; $i++) {
        $this->post('/login', [
            'email' => 'ratelimit@helpconnect.in',
            'password' => 'WrongPass@1',
        ]);
    }

    $this->post('/login', [
        'email' => 'ratelimit@helpconnect.in',
        'password' => 'WrongPass@1',
    ])->assertStatus(429);

    expect(AuditLog::query()->forEvent('auth.login_rate_limited')->exists())->toBeTrue();

    Role::query()->firstOrCreate(
        ['slug' => Role::PUBLIC_VISITOR],
        ['name' => 'Public Visitor', 'is_system' => true]
    );
    for ($i = 0; $i < 5; $i++) {
        $this->post('/register', [
            'name' => 'Rate Test',
            'email' => "invalid-email-{$i}",
            'phone' => '12345',
            'role' => Role::PUBLIC_VISITOR,
            'password' => 'short',
            'password_confirmation' => 'short',
        ]);
    }

    $this->post('/register', [
        'name' => 'Rate Test 6',
        'email' => 'sixth@helpconnect.in',
        'phone' => '9876543219',
        'role' => Role::PUBLIC_VISITOR,
        'password' => 'StrongPass@123',
        'password_confirmation' => 'StrongPass@123',
    ])->assertStatus(429);

    expect(AuditLog::query()->forEvent('auth.register_rate_limited')->exists())->toBeTrue();
});
