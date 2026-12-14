<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $checks = ['database' => false, 'cache' => false, 'redis' => false];
        try { DB::select('select 1'); $checks['database'] = true; } catch (\Throwable) {}
        try { cache()->store(config('cache.default'))->put('health:check', 'ok', 10); $checks['cache'] = cache()->store(config('cache.default'))->get('health:check') === 'ok'; } catch (\Throwable) {}
        try { Redis::connection()->ping(); $checks['redis'] = true; } catch (\Throwable) {}
        $healthy = $checks['database'] && ($checks['cache'] || config('cache.default') !== 'redis');
        return response()->json(['status' => $healthy ? 'ok' : 'degraded', 'checks' => $checks, 'app_env' => app()->environment()], $healthy ? 200 : 503);
    }
}
