<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use App\Models\Business;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOwnsBusiness
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $businessParam = $request->route('business');

        $business = $businessParam instanceof Business
            ? $businessParam
            : Business::query()->find($businessParam);

        if (! $business) {
            abort(404);
        }

        if (! $user || (int) $business->owner_id !== (int) $user->id) {
            AuditLog::recordSecurityEvent('security.cross_business_access_denied', $business, $user, [
                'path' => $request->path(),
                'target_business_id' => $business->id,
                'owner_id' => $business->owner_id,
            ]);

            abort(403, 'You are not authorized to access or modify another owner\'s business.');
        }

        return $next($request);
    }
}
