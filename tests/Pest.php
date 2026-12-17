<?php

declare(strict_types=1);

use Tests\TestCase;

/*
 * Pest bootstrap. The test infrastructure (parallel workers on PostgreSQL template databases, rewrite plan §9.2)
 * is configured in tests/TestCase.php and tests/Support.
 */

pest()->extend(TestCase::class)->in('Feature', 'Unit', 'Isolation');
