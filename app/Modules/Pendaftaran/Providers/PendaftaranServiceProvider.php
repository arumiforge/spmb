<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Providers;

use App\Modules\Pendaftaran\Applicant\Access\ApplicantLimits;
use App\Modules\Pendaftaran\Console\PruneDraftsCommand;
use App\Modules\Pendaftaran\Contracts\OpenRegistrationGate;
use App\Modules\Pendaftaran\Contracts\RegistrationGate;
use App\Platform\Modules\Contracts\GuideSection;
use App\Platform\Modules\Contracts\MenuItem;
use App\Platform\Modules\ModuleServiceProvider;
use Illuminate\Cache\RateLimiter;
use Illuminate\Console\Scheduling\Schedule;
use Override;

/**
 * Core module Pendaftaran (rewrite plan §13 R11; D-240…D-243): the public registration form (`/daftar`), its drafts,
 * submit, registration numbers, duplicate checks and closing rules. Applicants have no account (D-008); the private
 * link is App\Modules\Pendaftaran\Access\ApplicantAccessToken (D-241).
 *
 * The subscription gate (RegistrationGate) defaults to OpenRegistrationGate; the subscription module binds its own
 * class with `bind`, which wins over the `bindIf` here. Public routes live in Routes/public.php; expired drafts are
 * pruned hourly (`pendaftaran:drafts:prune`).
 */
final class PendaftaranServiceProvider extends ModuleServiceProvider
{
    public const string KEY = 'pendaftaran';

    #[Override]
    public function register(): void
    {
        parent::register();

        // Stateless default, so a plain (non-shared) binding is Octane-safe.
        $this->app->bindIf(RegistrationGate::class, OpenRegistrationGate::class);
    }

    public function boot(): void
    {
        $this->callAfterResolving(RateLimiter::class, ApplicantLimits::register(...));

        if ($this->app->runningInConsole()) {
            $this->commands([PruneDraftsCommand::class]);
        }
    }

    #[Override]
    public function schedule(Schedule $schedule): void
    {
        $schedule->command(PruneDraftsCommand::class)
            ->name('pendaftaran:drafts:prune')
            ->hourly()
            ->onOneServer()
            ->withoutOverlapping();
    }

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return 'Pendaftaran';
    }

    public function isCore(): bool
    {
        return true;
    }

    /**
     * Staff permissions of Data Pendaftar (R13, D-250). `pendaftar.verifikasi` belongs to Berkas.
     *
     * @return array<string, string>
     */
    #[Override]
    public function permissions(): array
    {
        return [
            'pendaftar.view' => 'Melihat data pendaftar',
            'pendaftar.create' => 'Menambah pendaftar lewat formulir cadangan',
            'pendaftar.edit' => 'Mengubah data pendaftar',
            'pendaftar.delete' => 'Menghapus data pendaftar',
            'pendaftar.export' => 'Mengunduh data pendaftar (Excel/PDF)',
        ];
    }

    /** @return list<MenuItem> */
    #[Override]
    public function menu(): array
    {
        return [
            new MenuItem('pendaftar', 'Data Pendaftar', route: 'pendaftar', permission: 'pendaftar.view', icon: 'user-multiple', order: 20),
        ];
    }

    /**
     * Public routes (R11) and the staff routes under `/admin` (R13, Routes/staff.php, Routes/staff-*.php).
     */
    public function routes(): void
    {
        $files = [__DIR__.'/../Routes/public.php', ...(glob(__DIR__.'/../Routes/staff*.php') ?: [])];

        foreach ($files as $path) {
            if (is_file($path)) {
                require $path;
            }
        }
    }

    public function guideSections(): array
    {
        // Pages live in app/Modules/Panduan/Guide/<page>.md (D-263); a permission hides a section from a role without it.
        return [
            new GuideSection('pendaftar-daftar', 'Data pendaftar', 'pendaftaran/daftar', order: 40, permission: 'pendaftar.view'),
            new GuideSection('pendaftar-ubah', 'Mengubah pendaftaran', 'pendaftaran/ubah', order: 41, permission: 'pendaftar.edit'),
            new GuideSection('pendaftar-tambah', 'Formulir cadangan', 'pendaftaran/tambah', order: 42, permission: 'pendaftar.create'),
            new GuideSection('pendaftar-hapus', 'Menghapus pendaftaran', 'pendaftaran/hapus', order: 43, permission: 'pendaftar.delete'),
        ];
    }
}
