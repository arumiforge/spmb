<?php

declare(strict_types=1);

namespace Tests\Browser\Fixtures;

use App\Central\Models\Domain;
use App\Central\Models\School;
use App\Console\Commands\Testing\BrowserFixture;

/**
 * The schools of the browser test install with their hosts (central; read only).
 */
final class DemoSchools implements BrowserFixture
{
    public function __invoke(array $data): array
    {
        return School::query()
            ->with('domains')
            ->orderBy('slug')
            ->get()
            ->map(fn (School $school): array => [
                'slug' => $school->slug,
                'name' => $school->name,
                'hosts' => $school->domains->map(fn (Domain $domain): string => $domain->host)->values()->all(),
            ])
            ->values()
            ->all();
    }
}
