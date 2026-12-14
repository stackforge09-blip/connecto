<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isSuperAdmin()) {
            AuditLog::recordSecurityEvent('security.unauthorized_admin_access', $user, $user, [
                'path' => $request->path(),
                'role' => $user?->role?->slug,
            ]);

            abort(403, 'Super Admin privileges are required to access this area.');
        }

        return $next($request);
    }
}
