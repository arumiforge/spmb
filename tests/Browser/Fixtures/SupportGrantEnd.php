<?php

declare(strict_types=1);

namespace Tests\Browser\Fixtures;

use App\Central\Support\SupportAccess;
use App\Console\Commands\Testing\BrowserFixture;
use App\Models\User;

/**
 * The current school (`--school`) switches support access off, as its Super Admin `$data['userId']` would on the
 * support access page.
 */
final class SupportGrantEnd implements BrowserFixture
{
    public function __invoke(array $data): array
    {
        $user = User::query()->findOrFail($data['userId'] ?? null);
        resolve(SupportAccess::class)->end($user);

        return ['ended' => true];
    }
}
