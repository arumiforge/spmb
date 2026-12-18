<?php

declare(strict_types=1);

namespace Tests\Support\Modules;

use App\Central\Models\School;
use App\Platform\Modules\Contracts\GuideSection;
use App\Platform\Modules\Contracts\MenuItem;
use App\Platform\Modules\ModuleServiceProvider;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Route;

/**
 * Test-only module with a route, a menu (one entry behind a permission), a guide section and a scheduled job.
 */
final class ContohSatuModule extends ModuleServiceProvider
{
    /** @var list<string> slugs of the schools the scheduled job ran for */
    public array $ranFor = [];

    public function key(): string
    {
        return 'contoh-satu';
    }

    public function label(): string
    {
        return 'Contoh Satu';
    }

    public function permissions(): array
    {
        return ['perlengkapan.view' => 'Melihat daftar perlengkapan murid'];
    }

    public function menu(): array
    {
        return [
            new MenuItem('contoh-satu', 'Contoh Satu', 'contoh-satu.index', order: 20),
            new MenuItem('contoh-satu-rahasia', 'Contoh Rahasia', 'contoh-satu.index', permission: 'perlengkapan.view', order: 21),
        ];
    }

    public function guideSections(): array
    {
        return [
            new GuideSection('contoh-satu', 'Contoh Satu', 'contoh-satu/panitia', ['panitia'], order: 20),
            new GuideSection('contoh-satu-umum', 'Contoh Satu untuk semua', 'contoh-satu/umum', order: 21),
        ];
    }

    public function routes(): void
    {
        Route::get('/contoh-satu', static fn (): string => 'satu')->name('contoh-satu.index');
    }

    public function schedule(Schedule $schedule): void
    {
        $schedule->call(fn () => $this->forEachSchool(function (School $school): void {
            $this->ranFor[] = $school->slug;
        }))->name('contoh-satu:job')->daily();
    }

    /**
     * Test access to the protected helper.
     */
    public function runScheduledWork(): void
    {
        $this->forEachSchool(function (School $school): void {
            $this->ranFor[] = $school->slug;
        });
    }
}
