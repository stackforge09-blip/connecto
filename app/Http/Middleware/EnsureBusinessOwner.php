<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureBusinessOwner
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isBusinessOwner()) {
            AuditLog::recordSecurityEvent('security.unauthorized_business_dashboard_access', $user, $user, [
                'path' => $request->path(),
                'role' => $user?->role?->slug,
            ]);

            abort(403, 'Business Owner role is required to access the business dashboard.');
        }

        return $next($request);
    }
}
