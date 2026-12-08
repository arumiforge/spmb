<?php

declare(strict_types=1);

use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\ViewerAccounts;

/**
 * The "sedang diperbarui" page (overhaul stage 3): the routes whose old PHP pages the new database
 * replaced keep their names and permission filters and show App/Updating until their React page arrives.
 *
 * @internal
 */
final class DiperbaruiTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;
    use ViewerAccounts;

    protected $namespace;
    protected $refresh = true;

    public function testPublicRegistrationPagesShowTheUpdatingPage(): void
    {
        foreach (['daftar', 'daftar/selesai', 'cek-status', 'tautan/abc123'] as $path) {
            $this->assertInertia($this->get($path), 'App/Updating', function (array $props) use ($path): void {
                $this->assertSame(lang('App.updatingTitle'), $props['t']['App']['updatingTitle'], $path);
            });
        }
    }

    public function testStaffPagesKeepTheirPermissionFilters(): void
    {
        $this->get('admin/pendaftar')->assertRedirectTo(site_url('masuk'));

        $noRights = $this->viewer('tamu1', ['dasbor.view']);
        $this->actingAs($noRights)->get('admin/pendaftar')->assertRedirectTo(site_url('admin/akses-ditolak'));
        $this->actingAs($noRights)->get('admin/berkas')->assertRedirectTo(site_url('admin/akses-ditolak'));

        $viewer = $this->viewer('lihat1');

        foreach (['admin/pendaftar', 'admin/pendaftar/5'] as $path) {
            $this->assertInertia($this->actingAs($viewer)->get($path), 'App/Updating');
        }

        $this->actingAs($viewer)->get('admin/pendaftar/tambah')->assertRedirectTo(site_url('admin/akses-ditolak'));
    }

    public function testNamedRoutesStillResolve(): void
    {
        foreach (['daftar', 'cek-status', 'pendaftar', 'pendaftar.tambah', 'gelombang', 'pengaturan.pendaftaran', 'berkas.antrean'] as $name) {
            $this->assertNotSame('', (string) url_to($name), $name);
        }
    }
}
