<?php

declare(strict_types=1);

namespace Tests\Browser\Fixtures;

use App\Central\Models\Domain;
use App\Central\Models\School;
use App\Console\Commands\Testing\BrowserFixture;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * TESTING ONLY (central): a school of the browser install with a given preset on a given host, created once by
 * `spmb:school:create` and reused by later calls, so the public site specs run on more than the `demo` preset (e.g.
 * `umum`). Several Playwright workers may ask at the same time: a PostgreSQL advisory lock lets one create it.
 * Data: `slug`, `host` (a `*.localhost` name), `preset`; optional `name`.
 */
final class SitusSchool implements BrowserFixture
{
    /** Advisory lock key shared by every call of this fixture. */
    private const int LOCK = 72_010_235;

    public function __invoke(array $data): array
    {
        $slug = $this->string($data, 'slug');
        $host = $this->string($data, 'host');
        $preset = $this->string($data, 'preset');
        $name = is_string($data['name'] ?? null) ? $data['name'] : 'Sekolah '.Str::headline($slug);

        $central = DB::connection('central');
        $central->select('select pg_advisory_lock(?)', [self::LOCK]);

        try {
            if (! School::query()->where('slug', $slug)->exists()) {
                $status = Artisan::call('spmb:school:create', [
                    'slug' => $slug,
                    'name' => $name,
                    '--domain' => [$host],
                    '--preset' => $preset,
                ]);

                if ($status !== 0) {
                    throw new RuntimeException("spmb:school:create {$slug} failed: ".Artisan::output());
                }
            }
        } finally {
            $central->select('select pg_advisory_unlock(?)', [self::LOCK]);
        }

        $school = School::query()->with('domains')->where('slug', $slug)->firstOrFail();

        return [
            'slug' => $school->slug,
            'name' => $school->name,
            'preset' => $preset,
            'hosts' => $school->domains->map(fn (Domain $domain): string => $domain->host)->values()->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function string(array $data, string $key): string
    {
        $value = $data[$key] ?? null;

        if (! is_string($value) || $value === '') {
            throw new RuntimeException("The fixture needs a non-empty `{$key}`.");
        }

        return $value;
    }
}
