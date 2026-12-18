<?php

declare(strict_types=1);

namespace App\Console\Commands\Testing;

/**
 * TESTING ONLY: a named piece of test data for the browser tests (tests/Browser/Fixtures, D-210), created through
 * `spmb:testing:fixture`. Runs inside the school given with `--school` (or centrally without one) and returns what
 * the spec needs (ids, sign-in names, secrets) as JSON-safe data.
 */
interface BrowserFixture
{
    /**
     * @param  array<string, mixed>  $data  the `--data` JSON object from the spec
     * @return array<array-key, mixed>
     */
    public function __invoke(array $data): array;
}
