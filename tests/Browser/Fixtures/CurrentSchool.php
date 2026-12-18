<?php

declare(strict_types=1);

namespace Tests\Browser\Fixtures;

use App\Central\Models\School;
use App\Console\Commands\Testing\BrowserFixture;
use Illuminate\Support\Facades\DB;

/**
 * The school a fixture runs in (`--school`) and its tenant database: proves fixtures run in the school's context.
 */
final class CurrentSchool implements BrowserFixture
{
    public function __invoke(array $data): array
    {
        $school = School::current();

        return [
            'slug' => $school?->slug,
            'database' => DB::connection('tenant')->getDatabaseName(),
        ];
    }
}
