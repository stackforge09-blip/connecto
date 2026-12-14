<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->safe()->only(['email', 'password']);
        $remember = (bool) $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            $attemptedUser = User::query()->where('email', $credentials['email'])->first();

            AuditLog::recordSecurityEvent('auth.login_failed', $attemptedUser, null, [
                'email' => $credentials['email'],
            ]);

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => 'The provided email or password is incorrect.',
                ]);
        }

        /** @var User $user */
        $user = Auth::user();

        if ($user->status !== UserStatus::Active) {
            $status = $user->status;
            $reason = $user->suspended_reason;

            AuditLog::recordSecurityEvent('auth.login_blocked_status', $user, $user, [
                'status' => $status->value,
                'reason' => $reason,
            ]);

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $message = $status === UserStatus::Suspended
                ? 'Your account has been suspended.'.($reason ? " Reason: {$reason}" : '')
                : 'Your account is currently deactivated. Please contact support to reactivate it.';

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => $message]);
        }

        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        AuditLog::recordSecurityEvent('auth.login_succeeded', $user, $user, [
            'role' => $user->role?->slug,
        ]);

        if (! $user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        return redirect()->intended(route($user->dashboardRouteName()));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user) {
            AuditLog::recordSecurityEvent('auth.logout', $user, $user);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('status', 'You have been signed out securely.');
    }
}
