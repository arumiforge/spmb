<?php

declare(strict_types=1);

use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Tes\TesFixtures;
use Tests\Support\Tes\TesJadwalHelpers;

/**
 * Package A — Pengaturan → Tes (React page Tes/Pengaturan, permission tes.atur).
 *
 * @internal
 */
final class TesJadwalPengaturanTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;
    use TesFixtures;
    use TesJadwalHelpers;

    protected $namespace;
    protected $refresh = true;

    public function testPermissions(): void
    {
        $this->get('admin/pengaturan/tes')->assertRedirectTo(site_url('masuk'));
        $this->post('admin/pengaturan/tes', ['defaultDurationMinutes' => '60'])->assertRedirectTo(site_url('masuk'));

        $panitia = $this->makeStaff('panitia');
        $this->actingAs($panitia)->get('admin/pengaturan/tes')->assertRedirectTo(site_url('admin/akses-ditolak'));
        $this->actingAs($panitia)->post('admin/pengaturan/tes', ['defaultDurationMinutes' => '60'])->assertRedirectTo(site_url('admin/akses-ditolak'));
        $this->assertSame(120, (int) setting('Tes.defaultDurationMinutes'));

        $this->assertInertia($this->actingAs($this->makeStaff('admin'))->get('admin/pengaturan/tes'), 'Tes/Pengaturan', function (array $props): void {
            $this->assertSame('Pengaturan Tes', $props['title']);
            $this->assertSame([
                'scheduleVisible'          => true,
                'instructions'             => (string) config('Tes')->instructions,
                'eligibleStatuses'         => ['registered', 'verified'],
                'requireCompleteDocuments' => false,
                'defaultDurationMinutes'   => '120',
            ], $props['values']);
            $labels = array_column($props['statuses'], 'label', 'value');
            $this->assertSame('Sudah diperiksa', $labels['verified']);
            $this->assertArrayNotHasKey('cancelled', $labels);
            $this->assertSame(['instructions' => 500, 'durationMin' => 30, 'durationMax' => 480], $props['limits']);
            $this->assertSame(site_url('admin/pengaturan/tes'), $props['action']);
            $this->assertSame('Tampilkan jadwal tes kepada pendaftar', $props['t']['TesJadwal']['scheduleVisible']);
        });
    }

    public function testSaveIsAudited(): void
    {
        $result = $this->actingAs($this->makeStaff('admin'))->post('admin/pengaturan/tes', [
            'scheduleVisible'          => '0',
            'eligibleStatuses'         => ['', 'verified', 'cancelled'],
            'requireCompleteDocuments' => '1',
            'instructions'             => 'Datang jam 7.',
            'defaultDurationMinutes'   => '90',
        ]);
        $result->assertRedirectTo(site_url('admin/pengaturan/tes'));
        $result->assertSessionHas('message', lang('TesJadwal.settingsSaved'));

        $this->assertFalse(setting('Tes.scheduleVisible'));
        $this->assertSame(['verified'], setting('Tes.eligibleStatuses'), 'cancelled is never eligible');
        $this->assertTrue(setting('Tes.requireCompleteDocuments'));
        $this->assertSame('Datang jam 7.', setting('Tes.instructions'));
        $this->assertSame(90, setting('Tes.defaultDurationMinutes'));
        $this->seeInDatabase('audit_logs', ['event' => 'settings_updated', 'subject_type' => 'settings', 'subject_id' => 'Tes']);
    }

    public function testInvalidValuesAreRefused(): void
    {
        $admin = $this->makeStaff('admin');
        $base  = ['eligibleStatuses' => ['registered'], 'defaultDurationMinutes' => '120', 'instructions' => ''];

        $duration = ['defaultDurationMinutes' => lang('TesJadwal.defaultDurationError', [30, 480])];
        $this->actingAs($admin)->post('admin/pengaturan/tes', ['defaultDurationMinutes' => '20'] + $base)->assertSessionHas('errors', $duration);
        $this->actingAs($admin)->post('admin/pengaturan/tes', ['defaultDurationMinutes' => '500'] + $base)->assertSessionHas('errors', $duration);
        $this->actingAs($admin)->post('admin/pengaturan/tes', ['instructions' => str_repeat('a', 501)] + $base)->assertSessionHas('errors', ['instructions' => lang('TesJadwal.instructionsTooLong', [500])]);
        $this->actingAs($admin)->post('admin/pengaturan/tes', ['eligibleStatuses' => ['']] + $base)->assertSessionHas('errors', ['eligibleStatuses' => lang('TesJadwal.eligibleNone')]);
        // The React form sends no key at all when every box is unticked.
        $this->actingAs($admin)->post('admin/pengaturan/tes', ['defaultDurationMinutes' => '120'])->assertSessionHas('errors', ['eligibleStatuses' => lang('TesJadwal.eligibleNone')]);
        $this->assertSame(['registered', 'verified'], setting('Tes.eligibleStatuses'));
        $this->dontSeeInDatabase('audit_logs', ['event' => 'settings_updated']);
    }
}
