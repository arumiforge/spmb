<?php

declare(strict_types=1);

namespace Tests\Browser\Fixtures;

use App\Console\Commands\Testing\BrowserFixture;
use Tests\Support\ReferenceFixtures;

/**
 * TESTING ONLY: loads the small fixed reference set of the PHP tests (a few regions, fictional schools) into the
 * reference database of the browser install, which starts empty. Upserts, so it may run more than once.
 */
final class ReferenceRegions implements BrowserFixture
{
    public function __invoke(array $data): array
    {
        ReferenceFixtures::load();

        return ['regions' => count(ReferenceFixtures::REGIONS)];
    }
}
