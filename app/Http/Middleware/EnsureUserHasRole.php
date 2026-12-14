<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! in_array($user->role?->slug, $roles, true)) {
            AuditLog::recordSecurityEvent('security.unauthorized_role_access', $user, $user, [
                'path' => $request->path(),
                'required_roles' => $roles,
                'actual_role' => $user?->role?->slug,
            ]);

            abort(403, 'You do not have the required role to perform this action.');
        }

        return $next($request);
    }
}
