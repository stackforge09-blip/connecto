<?php

use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\BusinessOnboardingReviewController;
use App\Http\Controllers\Admin\InquiryController;
use App\Http\Controllers\Admin\BusinessController as AdminBusinessController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\LocationController as AdminLocationController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Business\BusinessDashboardController;
use App\Http\Controllers\Business\BusinessOnboardingController;
use App\Http\Controllers\Business\RazorpayPaymentController;
use App\Http\Controllers\Public\RazorpayWebhookController;
use App\Http\Controllers\Public\BusinessProfileController;
use App\Http\Controllers\Public\BusinessMicrositeController;
use App\Http\Controllers\Public\CategoryController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\LocationController;
use App\Http\Controllers\Public\SearchController;
use App\Http\Controllers\Public\SitemapController;
use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Discovery, Search & SEO Routes
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/health', HealthController::class)->name('health');
Route::get('/search', [SearchController::class, 'index'])->name('search');
Route::get('/search/suggestions', [SearchController::class, 'suggestions'])
    ->middleware('throttle:search-suggestions')
    ->name('search.suggestions');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/category/{slug}', [CategoryController::class, 'show'])->name('category.show');
Route::post('/razorpay/webhook', RazorpayWebhookController::class)->name('razorpay.webhook');
Route::get('/business/{slug}/card', [BusinessMicrositeController::class, 'card'])->name('business.card');
Route::post('/business/{slug}/inquiries', [BusinessMicrositeController::class, 'inquiry'])->middleware('throttle:inquiries')->name('business.inquiries.store');
Route::get('/business/{slug}/contact/{type}', [BusinessMicrositeController::class, 'contact'])->middleware('throttle:contact-events')->name('business.contact.track');

/*
|--------------------------------------------------------------------------
| Guest Authentication Routes
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])
        ->middleware('throttle:register')
        ->name('register.store');

    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');

    Route::get('/forgot-password', [PasswordResetController::class, 'createForgot'])
        ->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'storeForgot'])
        ->middleware('throttle:password-reset')
        ->name('password.email');

    Route::get('/reset-password/{token}', [PasswordResetController::class, 'createReset'])
        ->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'storeReset'])
        ->middleware('throttle:password-reset')
        ->name('password.update');
});

/*
|--------------------------------------------------------------------------
| Authenticated Session, Email Verification & Profile Routes
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])
        ->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    Route::middleware('account.active')->group(function () {
        Route::get('/account/profile', [ProfileController::class, 'edit'])->name('account.profile');
        Route::patch('/account/profile', [ProfileController::class, 'update'])->name('account.profile.update');
        Route::put('/account/profile/password', [ProfileController::class, 'updatePassword'])->name('account.profile.password');
        Route::post('/account/profile/deactivate', [ProfileController::class, 'deactivate'])->name('account.profile.deactivate');
    });
});

/*
|--------------------------------------------------------------------------
| Business Owner Dashboard & Ownership-Protected Listing Management
|--------------------------------------------------------------------------
*/
Route::prefix('business')
    ->name('business.')
    ->middleware(['auth', 'account.active', 'verified', 'business_owner'])
    ->group(function () {
        Route::get('/dashboard', [BusinessDashboardController::class, 'index'])->name('dashboard');
        Route::get('/onboarding', [BusinessOnboardingController::class, 'start'])->name('onboarding.start');
        Route::get('/onboarding/{onboarding}/step/{step}', [BusinessOnboardingController::class, 'step'])->whereNumber('step')->name('onboarding.step');
        Route::post('/onboarding/{onboarding}/step/{step}', [BusinessOnboardingController::class, 'save'])->whereNumber('step')->name('onboarding.save');
        Route::get('/onboarding/{onboarding}/review', [BusinessOnboardingController::class, 'review'])->name('onboarding.review');
        Route::post('/onboarding/{onboarding}/submit', [BusinessOnboardingController::class, 'submit'])->name('onboarding.submit');
        Route::get('/payments/{payment}/checkout', [RazorpayPaymentController::class, 'checkout'])->name('payments.checkout');
        Route::post('/payments/{payment}/order', [RazorpayPaymentController::class, 'createOrder'])->middleware('throttle:payment-orders')->name('payments.order');
        Route::post('/payments/{payment}/verify', [RazorpayPaymentController::class, 'verify'])->name('payments.verify');
        Route::get('/listings/create', [BusinessDashboardController::class, 'create'])->name('listings.create');
        Route::post('/listings', [BusinessDashboardController::class, 'store'])->name('listings.store');

        Route::middleware('business.owner')->group(function () {
            Route::get('/listings/{business}', [BusinessDashboardController::class, 'show'])->name('listings.show');
            Route::get('/listings/{business}/edit', [BusinessDashboardController::class, 'edit'])->name('listings.edit');
            Route::patch('/listings/{business}', [BusinessDashboardController::class, 'update'])->name('listings.update');
            Route::delete('/listings/{business}', [BusinessDashboardController::class, 'destroy'])->name('listings.destroy');
            Route::get('/listings/{business}/inquiries', [BusinessDashboardController::class, 'inquiries'])->name('listings.inquiries');
            Route::patch('/listings/{business}/inquiries/{inquiry}', [BusinessDashboardController::class, 'updateInquiry'])->name('listings.inquiries.update');
            Route::post('/listings/{business}/membership/renew', [RazorpayPaymentController::class, 'createManualRenewal'])->middleware('throttle:payment-orders')->name('listings.membership.renew');
            Route::middleware('premium')->group(function () {
                Route::get('/listings/{business}/microsite', [\App\Http\Controllers\Business\MicrositeController::class, 'index'])->name('microsite.index');
                Route::patch('/listings/{business}/microsite/settings', [\App\Http\Controllers\Business\MicrositeController::class, 'updateSettings'])->name('microsite.settings');
                Route::patch('/listings/{business}/microsite/extras', [\App\Http\Controllers\Business\MicrositeController::class, 'updateExtras'])->name('microsite.extras');
                Route::post('/listings/{business}/microsite/photos', [\App\Http\Controllers\Business\MicrositeController::class, 'storePhotos'])->name('microsite.photos.store');
                Route::delete('/listings/{business}/microsite/photos/{photo}', [\App\Http\Controllers\Business\MicrositeController::class, 'destroyPhoto'])->name('microsite.photos.destroy');
                Route::post('/listings/{business}/microsite/services', [\App\Http\Controllers\Business\MicrositeController::class, 'storeService'])->name('microsite.services.store');
                Route::patch('/listings/{business}/microsite/services/{service}', [\App\Http\Controllers\Business\MicrositeController::class, 'updateService'])->name('microsite.services.update');
                Route::delete('/listings/{business}/microsite/services/{service}', [\App\Http\Controllers\Business\MicrositeController::class, 'destroyService'])->name('microsite.services.destroy');
                Route::post('/listings/{business}/microsite/products', [\App\Http\Controllers\Business\MicrositeController::class, 'storeProduct'])->name('microsite.products.store');
                Route::patch('/listings/{business}/microsite/products/{product}', [\App\Http\Controllers\Business\MicrositeController::class, 'updateProduct'])->name('microsite.products.update');
                Route::delete('/listings/{business}/microsite/products/{product}', [\App\Http\Controllers\Business\MicrositeController::class, 'destroyProduct'])->name('microsite.products.destroy');
            });
        });
    });

/*
|--------------------------------------------------------------------------
| Public Business Profile (placed after /business/* owner routes)
|--------------------------------------------------------------------------
*/
Route::get('/business/{slug}', [BusinessProfileController::class, 'show'])
    ->where('slug', '(?!dashboard$|listings$).+')
    ->name('business.public.show');

/*
|--------------------------------------------------------------------------
| Super Admin Dashboard & User Lifecycle Controls
|--------------------------------------------------------------------------
*/
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'account.active', 'verified', 'super_admin'])
    ->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/settings', [\App\Http\Controllers\Admin\SiteSettingsController::class, 'edit'])->name('settings');
        Route::patch('/settings', [\App\Http\Controllers\Admin\SiteSettingsController::class, 'update'])->name('settings.update');
        Route::get('/inquiries', [InquiryController::class, 'index'])->name('inquiries');
        Route::get('/businesses', [AdminBusinessController::class, 'index'])->name('businesses.index');
        Route::get('/businesses/create', [AdminBusinessController::class, 'create'])->name('businesses.create');
        Route::post('/businesses', [AdminBusinessController::class, 'store'])->name('businesses.store');
        Route::get('/businesses/{business}/edit', [AdminBusinessController::class, 'edit'])->name('businesses.edit');
        Route::patch('/businesses/{business}', [AdminBusinessController::class, 'update'])->name('businesses.update');
        Route::delete('/businesses/bulk', [AdminBusinessController::class, 'bulkDestroy'])->name('businesses.bulk-destroy');
        Route::patch('/businesses/{business}/availability', [AdminBusinessController::class, 'toggleAvailability'])->name('businesses.availability');
        Route::delete('/businesses/{business}', [AdminBusinessController::class, 'destroy'])->name('businesses.destroy');
        Route::get('/businesses/{business}', [AdminBusinessController::class, 'show'])->name('businesses.show');
        Route::patch('/businesses/{business}/moderate', [AdminBusinessController::class, 'moderate'])->name('businesses.moderate');
        Route::get('/categories', [AdminCategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [AdminCategoryController::class, 'store'])->name('categories.store');
        Route::patch('/categories/{category}', [AdminCategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');
        Route::get('/locations', [AdminLocationController::class, 'index'])->name('locations.index');
        Route::post('/locations/import', [AdminLocationController::class, 'import'])->name('locations.import');
        Route::post('/users/{user}/activate', [AdminDashboardController::class, 'activateUser'])->name('users.activate');
        Route::post('/users/{user}/suspend', [AdminDashboardController::class, 'suspendUser'])->name('users.suspend');
        Route::post('/users/{user}/deactivate', [AdminDashboardController::class, 'deactivateUser'])->name('users.deactivate');
        Route::post('/onboarding/{onboarding}/approve', [BusinessOnboardingReviewController::class, 'approve'])->name('onboarding.approve');
        Route::post('/onboarding/{onboarding}/reject', [BusinessOnboardingReviewController::class, 'reject'])->name('onboarding.reject');
    });

/*
|--------------------------------------------------------------------------
| SEO-Friendly State / City / Category Location Routes (Registered Last)
|--------------------------------------------------------------------------
*/
$reservedStatePattern = '^(?!account$|admin$|business$|category$|email$|login$|register$|logout$|forgot-password$|reset-password$|search$|sitemap\.xml$|up$)[a-z0-9-]+$';

Route::get('/{state}/{city}', [LocationController::class, 'city'])
    ->where(['state' => $reservedStatePattern, 'city' => '[a-z0-9-]+'])
    ->name('location.city');

Route::get('/{state}/{city}/{category}', [LocationController::class, 'cityCategory'])
    ->where(['state' => $reservedStatePattern, 'city' => '[a-z0-9-]+', 'category' => '[a-z0-9-]+'])
    ->name('location.city.category');
