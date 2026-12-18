<?php

declare(strict_types=1);

use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * "Kondisi server" (`/kondisi-server`, D-203): read-only server state for Platform Admins on the central hosts.
 */
beforeEach(function (): void {
    $this->withoutVite();
    $this->admin = PlatformUser::factory()->twoFactor()->create();
});

it('shows versions, services, queues, backups, disk and migrations to a Platform Admin', function (): void {
    config(['inertia.ssr.enabled' => false, 'pdf.gotenberg.url' => null]);

    $this->actingAs($this->admin, 'platform')->get('http://localhost/kondisi-server')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Platform/KondisiServer')
            ->where('title', 'Kondisi server')
            ->where('versions.php', PHP_VERSION)
            ->where('versions.laravel', app()->version())
            ->where('versions.postgresql', fn (?string $version): bool => is_string($version) && preg_match('/^\d+/', $version) === 1)
            ->where('versions.valkey', fn (?string $version): bool => is_string($version) && $version !== '')
            ->where('services', fn ($services): bool => collect($services)->pluck('status', 'key')->all() === [
                'central' => 'ok',
                'reference' => 'ok',
                'valkey' => 'ok',
                'valkey_cache' => 'ok',
                'storage' => 'ok',
                'ssr' => 'skip',
                'gotenberg' => 'skip',
            ])
            ->where('queues.horizon', 'inactive')
            ->where('queues.queues', fn ($queues): bool => collect($queues)->pluck('name')->all()
                === ['high', 'default', 'messages', 'pdf', 'provisioning', 'maintenance', 'low'])
            ->where('backups', ['pgbackrest' => false, 'r2' => false])
            ->where('disk.total', fn (?int $total): bool => $total !== null && $total > 0)
            ->where('migrations.central.status', 'ok')
            ->where('migrations.reference.status', 'ok')
            ->has('checkedAt'));
});

it('counts failed jobs per queue from the central table', function (): void {
    foreach (['pdf', 'pdf', 'messages'] as $index => $queue) {
        DB::connection('central')->table('failed_jobs')->insert([
            'uuid' => 'uuid-'.$index,
            'connection' => 'redis',
            'queue' => $queue,
            'payload' => '{}',
            'exception' => 'RuntimeException',
        ]);
    }

    $this->actingAs($this->admin, 'platform')->get('http://localhost/kondisi-server')
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('queues.queues', fn ($queues): bool => collect($queues)->pluck('failed', 'name')->only(['pdf', 'messages', 'low'])->all()
                === ['messages' => 1, 'pdf' => 2, 'low' => 0]));
});

it('says only whether backups are configured, never the values', function (): void {
    config(['monitoring.backup.pgbackrest_stanza' => 'spmb-stanza-rahasia', 'monitoring.backup.r2_bucket' => null]);

    $this->actingAs($this->admin, 'platform')->get('http://localhost/kondisi-server')
        ->assertInertia(fn (Assert $page): Assert => $page->where('backups', ['pgbackrest' => true, 'r2' => false]))
        ->assertDontSee('spmb-stanza-rahasia');
});

it('lists each school by name with whether its database is up to date', function (): void {
    $school = school('a');
    School::forgetCurrent();

    $this->actingAs($this->admin, 'platform')->get('http://localhost/kondisi-server')
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('migrations.schools', [['name' => $school->name, 'status' => 'ok', 'pending' => 0]]));

    // The test school's database outlives the test: the removed row is put back afterwards.
    $last = $school->execute(static function (): array {
        $row = (array) DB::connection('tenant')->table('migrations')->orderByDesc('id')->first();
        DB::connection('tenant')->table('migrations')->where('id', $row['id'])->delete();

        return $row;
    });

    try {
        $this->actingAs($this->admin, 'platform')->get('http://localhost/kondisi-server')
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('migrations.schools', [['name' => $school->name, 'status' => 'behind', 'pending' => 1]]));
    } finally {
        $school->execute(static fn () => DB::connection('tenant')->table('migrations')->insert($last));
    }

    expect(School::current())->toBeNull();
});

it('is for Platform Admins only and never on a school host', function (): void {
    $this->get('http://localhost/kondisi-server')->assertRedirect();

    school('a');
    School::forgetCurrent();

    $this->actingAs($this->admin, 'platform')->get('http://a.test/kondisi-server')->assertNotFound();
});
