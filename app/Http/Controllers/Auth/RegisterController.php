<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $role = Role::query()->where('slug', $validated['role'])->firstOrFail();

        $user = User::create([
            'role_id' => $role->id,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => $validated['password'],
            'status' => UserStatus::Active,
        ]);

        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();

        AuditLog::recordSecurityEvent('auth.registered', $user, $user, [
            'role' => $role->slug,
        ]);

        return redirect()
            ->route('verification.notice')
            ->with('status', 'Account created! Please verify your email address using the link we sent.');
    }
}
