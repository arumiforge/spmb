<?php

declare(strict_types=1);

use Illuminate\Routing\Route;

/**
 * `php artisan optimize` caches the routes and refuses a name used by two routes (the image build runs it). Routes
 * repeated per central host must be named for one host only.
 */
it('gives every route name to one route only', function (): void {
    expect(config('multitenancy.central_domains'))->toHaveCount(2);

    $names = array_values(array_filter(array_map(
        static fn (Route $route): ?string => $route->getName(),
        resolve('router')->getRoutes()->getRoutes(),
    )));

    $duplicates = array_keys(array_filter(array_count_values($names), static fn (int $count): bool => $count > 1));

    expect($duplicates)->toBe([]);
});
