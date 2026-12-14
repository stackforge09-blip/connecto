<?php

namespace App\Http\Controllers\Account;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\UpdatePasswordRequest;
use App\Http\Requests\Account\UpdateProfileRequest;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('account.profile', [
            'user' => $request->user()->load('role'),
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        $oldValues = [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
        ];

        $emailChanged = $validated['email'] !== $user->email;

        $user->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
        ]);

        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }

        AuditLog::record('account.profile_updated', $user, $user, $oldValues, [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'email_changed' => $emailChanged,
        ]);

        $message = $emailChanged
            ? 'Profile updated. Please verify your new email address via the link sent to your inbox.'
            : 'Profile details updated successfully.';

        return back()->with('status', $message);
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $user->forceFill([
            'password' => Hash::make($request->validated('password')),
        ])->save();

        $request->session()->regenerate();

        AuditLog::recordSecurityEvent('account.password_changed', $user, $user);

        return back()->with('status', 'Password updated successfully.');
    }

    public function deactivate(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        Gate::authorize('deactivate', $user);

        $user->forceFill([
            'status' => UserStatus::Inactive,
            'deactivated_at' => now(),
        ])->save();

        AuditLog::recordSecurityEvent('account.deactivated', $user, $user, [
            'self_service' => true,
        ]);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('status', 'Your account has been deactivated.');
    }
}
