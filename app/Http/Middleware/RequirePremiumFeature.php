<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequirePremiumFeature
{
    public function handle(Request $request, Closure $next): Response
    {
        $business = $request->route('business');
        abort_unless($business && $business->hasValidPaidEntitlement(), 403, 'An active Premium subscription is required for microsite editing.');
        return $next($request);
    }
}
