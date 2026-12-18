<?php

declare(strict_types=1);

namespace Tests\Browser\Fixtures;

use App\Central\Models\Domain;
use App\Central\Models\School;
use App\Console\Commands\Testing\BrowserFixture;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

/**
 * TESTING ONLY: a third school on the `umum` preset for the registration specs, on its own host, so the two demo
 * schools other specs use stay as they are (central). Created on first use with `spmb:school:create --preset=umum`
 * and reused afterwards; a lock keeps parallel workers from creating it twice. Data (optional): none.
 */
final class UmumSchool implements BrowserFixture
{
    public const string SLUG = 'uji-umum';

    public const string NAME = 'Sekolah Uji Umum';

    public const string HOST = 'umum.localhost';

    public const string PRESET = 'umum';

    public function __invoke(array $data): array
    {
        Cache::lock('browser-fixture:umum-school', 180)->block(170, function (): void {
            if (School::query()->where('slug', self::SLUG)->exists()) {
                return;
            }

            $status = Artisan::call('spmb:school:create', [
                'slug' => self::SLUG,
                'name' => self::NAME,
                '--domain' => [self::HOST],
                '--preset' => self::PRESET,
                '--no-interaction' => true,
            ]);

            if ($status !== 0) {
                throw new RuntimeException('spmb:school:create failed: '.Artisan::output());
            }
        });

        $school = School::query()->with('domains')->where('slug', self::SLUG)->firstOrFail();

        return [
            'slug' => $school->slug,
            'name' => $school->name,
            'preset' => self::PRESET,
            'hosts' => $school->domains->map(fn (Domain $domain): string => $domain->host)->values()->all(),
        ];
    }
}
