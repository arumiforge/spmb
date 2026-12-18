<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Auth\Roles\RoleSynchronizer;
use App\Auth\Roles\SchoolRole;
use App\Auth\TemporaryPassword;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Models\User;
use App\Tenancy\SchoolDatabaseManager;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Prepares an environment: central and reference migrations, the tenant template, and optionally two demo
 * schools with the `demo` preset (D-186). Safe to run again: existing schools are migrated instead of created, and
 * the preset only adds what they are missing. Each demo school gets a Super Admin (`admin`) and the platform gets one
 * Platform Admin (`platform`); in local and testing their password is DEMO_PASSWORD, elsewhere a temporary password
 * is printed once (docs/development.md).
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

    public const string DEMO_PRESET = 'demo';

    /** Demo-only password, used in the local and testing environments only. */
    public const string DEMO_PASSWORD = 'demo-spmb-2027';

    public const string DEMO_ADMIN_USERNAME = 'admin';

    public const string DEMO_PLATFORM_EMAIL = 'platform@example.com';

    public const string DEMO_PLATFORM_USERNAME = 'platform';

    public function handle(SchoolDatabaseManager $databases, RoleSynchronizer $roles): int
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
                $roles->syncSchool($school);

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

        if ($this->call('spmb:preset:apply', [
            'preset' => self::DEMO_PRESET,
            '--school' => array_keys(self::DEMO_SCHOOLS),
        ]) !== self::SUCCESS) {
            return self::FAILURE;
        }

        foreach (self::DEMO_SCHOOLS as $slug => $demo) {
            School::query()->where('slug', $slug)->firstOrFail()->execute(function () use ($demo): void {
                $this->demoSuperAdmin($demo['host']);
            });
        }

        $this->demoPlatformAdmin();

        return self::SUCCESS;
    }

    /**
     * The demo password in local and testing; elsewhere a temporary password that must be changed.
     *
     * @return array{0: string, 1: bool}
     */
    private function demoPassword(): array
    {
        return app()->environment('local', 'testing')
            ? [self::DEMO_PASSWORD, false]
            : [TemporaryPassword::generate(), true];
    }

    private function demoSuperAdmin(string $host): void
    {
        if (User::query()->where('username', self::DEMO_ADMIN_USERNAME)->exists()) {
            return;
        }

        [$password, $mustChange] = $this->demoPassword();

        $user = User::query()->create([
            'name' => 'Admin Demo',
            'username' => self::DEMO_ADMIN_USERNAME,
            'email' => self::DEMO_ADMIN_USERNAME.'@'.$host,
            'password' => $password,
            'password_change_required' => $mustChange,
        ]);
        $user->assignRole(SchoolRole::SuperAdmin->value);

        $this->line("Demo Super Admin on {$host}: ".self::DEMO_ADMIN_USERNAME.($mustChange ? " / temporary password {$password}" : ''));
    }

    private function demoPlatformAdmin(): void
    {
        if (PlatformUser::query()->where('username', self::DEMO_PLATFORM_USERNAME)->exists()) {
            return;
        }

        [$password, $mustChange] = $this->demoPassword();

        PlatformUser::query()->create([
            'name' => 'Platform Admin Demo',
            'username' => self::DEMO_PLATFORM_USERNAME,
            'email' => self::DEMO_PLATFORM_EMAIL,
            'password' => $password,
            'password_change_required' => $mustChange,
        ]);

        $this->line('Demo Platform Admin: '.self::DEMO_PLATFORM_USERNAME.($mustChange ? " / temporary password {$password}" : ''));
    }
}
