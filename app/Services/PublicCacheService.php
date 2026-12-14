<?php

namespace App\Services;

use Closure;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;

class PublicCacheService
{
    private const VERSION_KEY = 'helpconnect:public-cache-version';

    private function store(): Repository
    {
        return Cache::store(config('cache.default'));
    }

    public function remember(string $key, int $seconds, Closure $callback): mixed
    {
        $version = (int) $this->store()->get(self::VERSION_KEY, 1);
        return $this->store()->remember("helpconnect:public:v{$version}:{$key}", $seconds, $callback);
    }

    public function flush(): void
    {
        $store = $this->store();
        $store->forever(self::VERSION_KEY, ((int) $store->get(self::VERSION_KEY, 1)) + 1);
    }
}
