<?php

declare(strict_types=1);

use Illuminate\Routing\Route;
use Tests\Isolation\RouteCoverage;

it('has an isolation case or a central entry for every route', function (): void {
    $missing = [];

    /** @var Route $route */
    foreach (resolve('router')->getRoutes()->getRoutes() as $route) {
        foreach (array_diff($route->methods(), ['HEAD']) as $method) {
            $key = $method.' '.$route->uri();

            if (! array_key_exists($key, RouteCoverage::CENTRAL) && ! array_key_exists($key, RouteCoverage::CASES)) {
                $missing[] = $key;
            }
        }
    }

    expect($missing)->toBe([], 'Routes without an isolation case (add one to tests/Isolation/RouteCoverage.php): '.implode(', ', $missing));
});

it('points every isolation case at an existing test file', function (): void {
    foreach (RouteCoverage::CASES as $route => $file) {
        expect(base_path($file))->toBeFile("Isolation case for [{$route}] is missing");
    }
});

it('has no stale entries', function (): void {
    $routes = [];

    /** @var Route $route */
    foreach (resolve('router')->getRoutes()->getRoutes() as $route) {
        foreach (array_diff($route->methods(), ['HEAD']) as $method) {
            $routes[] = $method.' '.$route->uri();
        }
    }

    $stale = array_diff([...array_keys(RouteCoverage::CENTRAL), ...array_keys(RouteCoverage::CASES)], $routes);

    expect($stale)->toBe([]);
});
