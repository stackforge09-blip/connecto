<?php

namespace App\Providers;

use App\Enums\UserStatus;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\Category;
use App\Models\Inquiry;
use App\Models\Product;
use App\Models\QrCode;
use App\Models\Service;
use App\Models\Subscription;
use App\Models\User;
use App\Policies\BusinessPolicy;
use App\Policies\InquiryPolicy;
use App\Policies\ProductPolicy;
use App\Policies\QrCodePolicy;
use App\Policies\ServicePolicy;
use App\Policies\UserPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use App\Services\PublicCacheService;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Facades\URL;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
   {
    // Fix CSS and JS loading through ngrok HTTPS
    if (request()->server('HTTP_X_FORWARDED_PROTO') === 'https') {
        URL::forceScheme('https');
    }

    Paginator::useBootstrapFive();

    Password::defaults(function () {
        return Password::min(8)
            ->letters()
            ->mixedCase()
            ->numbers()
            ->symbols();
    });

    $this->registerPolicies();
    $this->registerGates();
    $this->registerRateLimiters();
    $this->registerPublicCacheInvalidation();
}

    private function registerPublicCacheInvalidation(): void
    {
        foreach ([Business::class, Category::class, Product::class, Service::class, Subscription::class] as $model) {
            $model::saved(fn () => app(PublicCacheService::class)->flush());
            $model::deleted(fn () => app(PublicCacheService::class)->flush());
        }
    }

    private function registerPolicies(): void
    {
        Gate::policy(Business::class, BusinessPolicy::class);
        Gate::policy(Product::class, ProductPolicy::class);
        Gate::policy(Service::class, ServicePolicy::class);
        Gate::policy(QrCode::class, QrCodePolicy::class);
        Gate::policy(Inquiry::class, InquiryPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
    }

    private function registerGates(): void
    {
        Gate::define('access-admin-dashboard', function (User $user): bool {
            return $user->status === UserStatus::Active && $user->isSuperAdmin();
        });

        Gate::define('access-business-dashboard', function (User $user): bool {
            return $user->status === UserStatus::Active && $user->isBusinessOwner();
        });

        Gate::define('manage-user-accounts', function (User $user): bool {
            return $user->status === UserStatus::Active && $user->isSuperAdmin();
        });

        Gate::define('manage-business', function (User $user, Business $business): bool {
            return $user->status === UserStatus::Active
                && $user->isBusinessOwner()
                && (int) $business->owner_id === (int) $user->id;
        });
    }

    private function registerRateLimiters(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $email = Str::lower((string) $request->input('email', ''));
            $key = $email.'|'.$request->ip();

            return Limit::perMinute(5)->by($key)->response(function (Request $req, array $headers) use ($email) {
                AuditLog::recordSecurityEvent('auth.login_rate_limited', null, null, [
                    'email' => $email,
                ]);

                $retryAfter = (int) ($headers['Retry-After'] ?? 60);

                if ($req->expectsJson()) {
                    return response()->json([
                        'message' => "Too many login attempts. Please try again in {$retryAfter} seconds.",
                    ], 429, $headers);
                }

                return response()->view('errors.429', [
                    'message' => "Too many login attempts. Please try again in {$retryAfter} seconds.",
                    'retryAfter' => $retryAfter,
                ], 429, $headers);
            });
        });

        RateLimiter::for('register', function (Request $request) {
            return Limit::perMinute(5)->by((string) $request->ip())->response(function (Request $req, array $headers) {
                AuditLog::recordSecurityEvent('auth.register_rate_limited', null, null, [
                    'email' => Str::lower((string) $req->input('email', '')),
                ]);

                $retryAfter = (int) ($headers['Retry-After'] ?? 60);

                if ($req->expectsJson()) {
                    return response()->json([
                        'message' => "Too many registration attempts. Please try again in {$retryAfter} seconds.",
                    ], 429, $headers);
                }

                return response()->view('errors.429', [
                    'message' => "Too many registration attempts. Please wait {$retryAfter} seconds before trying again.",
                    'retryAfter' => $retryAfter,
                ], 429, $headers);
            });
        });

        RateLimiter::for('password-reset', function (Request $request) {
            $email = Str::lower((string) $request->input('email', ''));

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });

        RateLimiter::for('search-suggestions', function (Request $request) {
            return Limit::perMinute(30)->by((string) $request->ip());
        });

        RateLimiter::for('inquiries', function (Request $request) {
            return Limit::perMinute(5)->by('inquiry|'.$request->ip().'|'.$request->route('slug'));
        });

        RateLimiter::for('contact-events', function (Request $request) {
            return Limit::perMinute(30)->by('contact|'.$request->ip().'|'.$request->route('slug').'|'.$request->route('type'));
        });

        RateLimiter::for('payment-orders', function (Request $request) {
            return Limit::perMinute(3)->by('payment-order|'.$request->user()?->id.'|'.$request->ip());
        });
    }
}
