<?php

use App\Services\BusinessSearchService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('search service avoids select star, avoids N+1 queries, and uses mysql indexes in explain plans', function () {
    $this->seed(DatabaseSeeder::class);

    DB::flushQueryLog();
    DB::enableQueryLog();

    $paginator = app(BusinessSearchService::class)->search([
        'city' => 'mumbai',
        'category' => 'restaurants-food',
        'verified' => true,
        'premium' => true,
    ], 12);

    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    // 3 filter lookups + count + listing + 8 eager-loaded relations
    expect($paginator->total())->toBe(1)
        ->and(count($queries))->toBeLessThanOrEqual(13);

    // A full page of results must not cost more than count + listing + 8 relations (no N+1)
    DB::flushQueryLog();
    DB::enableQueryLog();
    $fullPage = app(BusinessSearchService::class)->search([], 12);
    $fullPageQueries = DB::getQueryLog();
    DB::disableQueryLog();

    expect($fullPage->count())->toBe(12)
        ->and(count($fullPageQueries))->toBeLessThanOrEqual(10);

    // Ensure main businesses listing query projects explicit columns, not SELECT *
    $businessSelectSql = collect($queries)
        ->pluck('query')
        ->first(fn (string $sql) => str_contains($sql, 'from `businesses`') && ! str_contains($sql, 'count(*)'));

    expect($businessSelectSql)->not->toBeNull()
        ->and($businessSelectSql)->not->toContain('select *');

    // Verify MySQL EXPLAIN uses FULLTEXT index on natural/boolean keyword search
    $explain = DB::select("EXPLAIN SELECT businesses.id, businesses.name FROM businesses WHERE businesses.status = 'published' AND MATCH(businesses.name, businesses.tagline, businesses.description) AGAINST ('+Dakshin*' IN BOOLEAN MODE)");

    expect($explain)->not->toBeEmpty()
        ->and(strtolower((string) $explain[0]->type))->toBe('fulltext')
        ->and($explain[0]->key)->toBe('ft_businesses_search');
});
