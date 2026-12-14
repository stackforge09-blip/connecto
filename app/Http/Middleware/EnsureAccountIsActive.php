<?php

namespace App\Http\Middleware;

use App\Enums\UserStatus;
use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        if ($user->status !== UserStatus::Active) {
            $statusLabel = $user->status === UserStatus::Suspended ? 'suspended' : 'deactivated';
            $reason = $user->suspended_reason ? ' Reason: '.$user->suspended_reason : '';

            AuditLog::recordSecurityEvent('security.session_terminated_inactive', $user, $user, [
                'status' => $user->status->value,
                'path' => $request->path(),
            ]);

            Auth::logout();

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => "Your account has been {$statusLabel}.{$reason}",
                ], 403);
            }

            return redirect()->route('login')->withErrors([
                'email' => "Your account is currently {$statusLabel}.{$reason} Please contact support to restore access.",
            ]);
        }

        return $next($request);
    }
}
