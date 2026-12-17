<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Central\Models\School;
use App\Tenancy\SchoolDatabaseManager;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Prepares an environment: central and reference migrations, the tenant template, and optionally two demo
 * schools. Safe to run again: existing schools are migrated instead of created.
 */
#[Signature('spmb:install {--demo : Also create the demo schools demo-satu (satu.localhost) and demo-dua (dua.localhost)}')]
#[Description('Migrate central and reference, build the tenant template and optionally create demo schools')]
final class InstallCommand extends Command
{
    /** @var array<string, array{name: string, host: string}> */
    public const array DEMO_SCHOOLS = [
        'demo-satu' => ['name' => 'Sekolah Demo Satu', 'host' => 'satu.localhost'],
        'demo-dua' => ['name' => 'Sekolah Demo Dua', 'host' => 'dua.localhost'],
    ];

    public function handle(SchoolDatabaseManager $databases): int
    {
        $this->components->task('Central migrations', fn (): bool => $this->call('migrate', ['--force' => true]) === self::SUCCESS);

        $this->components->task('Reference migrations', fn (): bool => $this->call('migrate', [
            '--database' => 'reference',
            '--path' => database_path('migrations/reference'),
            '--realpath' => true,
            '--force' => true,
        ]) === self::SUCCESS);

        $this->components->task('Tenant template '.$databases->template(), function () use ($databases): bool {
            $databases->ensureTemplate();

            return true;
        });

        if (! $this->option('demo')) {
            return self::SUCCESS;
        }

        foreach (self::DEMO_SCHOOLS as $slug => $demo) {
            $school = School::query()->where('slug', $slug)->first();

            if ($school instanceof School) {
                $database = $school->getDatabaseName();

                if (! $databases->exists($database)) {
                    $databases->create($database);
                }

                $databases->migrate($database);

                if (! $school->domains()->where('host', $demo['host'])->exists()) {
                    $school->domains()->create(['host' => $demo['host'], 'is_primary' => ! $school->domains()->exists()]);
                }

                $this->line("Demo school [{$slug}] exists; migrated.");

                continue;
            }

            $status = $this->call('spmb:school:create', [
                'slug' => $slug,
                'name' => $demo['name'],
                '--domain' => [$demo['host']],
            ]);

            if ($status !== self::SUCCESS) {
                return self::FAILURE;
            }
        }

        return self::SUCCESS;
    }
}
