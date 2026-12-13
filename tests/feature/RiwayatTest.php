<?php

declare(strict_types=1);

use App\Models\UserModel;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Modules\Riwayat\Libraries\AuditPresenter;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;

/**
 * Audit log viewer (Riwayat Perubahan): permissions, filters, readable values.
 *
 * @internal
 */
final class RiwayatTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;

    protected $namespace;
    protected $refresh = true;

    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
        $this->resetServices();
    }

    private function makeUser(string $group, string $name): User
    {
        $users = model(UserModel::class, false);
        $users->save(new User(['username' => 'u' . $group, 'email' => $group . '@example.test', 'password' => 'Rahasia-Kuat-2027', 'full_name' => $name]));
        $user = $users->findById($users->getInsertID());
        $user->addGroup($group);

        return $user;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function log(array $row): int
    {
        db_connect()->table('audit_logs')->insert($row + ['created_at' => '2027-01-10 09:30:00']);

        return (int) db_connect()->insertID();
    }

    public function testAdminSekolahSeesTheLog(): void
    {
        $admin = $this->makeUser('admin', 'Siti Aminah');
        $id    = $this->log(['user_id' => $admin->id, 'event' => 'settings_updated', 'subject_type' => 'settings', 'subject_id' => 'School', 'description' => 'Identitas sekolah diubah']);

        $this->assertInertia($this->actingAs($admin)->get('admin/riwayat'), 'Riwayat/Index', function (array $props) use ($id, $admin): void {
            $this->assertSame('Riwayat Perubahan', $props['title']);
            $this->assertSame('Riwayat Perubahan', $props['breadcrumbs'][1]['label']);
            $row = $props['entries']['data'][0];
            $this->assertSame($id, $row['id']);
            $this->assertSame('Identitas sekolah diubah', $row['summary']);
            $this->assertSame('Pengaturan · Identitas Sekolah', $row['subject']);
            $this->assertSame('Pengaturan diubah', $row['event']['label']);
            $this->assertSame('settings_updated', $row['event']['code']);
            $this->assertStringStartsWith('10 Januari 2027, 09.30', $row['time']);
            $this->assertSame('Siti Aminah', $row['who']);
            $this->assertSame(url_to('riwayat.detail', $id), $row['url']);
            $this->assertContains(['value' => (string) $admin->id, 'label' => 'Siti Aminah'], $props['options']['users']);
            $this->assertContains(['value' => 'sistem', 'label' => lang('Riwayat.system')], $props['options']['users']);
            $this->assertSame('-waktu', $props['entries']['meta']['sort']);
            $this->assertNull($props['subject']);
            $this->assertFalse($props['dateInvalid']);
            $this->assertSame(lang('Riwayat.title'), $props['t']['Riwayat']['title']);
        });
    }

    public function testSuperAdminSeesTheLog(): void
    {
        $this->assertInertia($this->actingAs($this->makeUser('superadmin', 'Budi Santoso'))->get('admin/riwayat'), 'Riwayat/Index');
    }

    public function testRolesWithoutPermissionAreTurnedAway(): void
    {
        foreach (['panitia', 'petugas_tes', 'pimpinan'] as $group) {
            $user = $this->makeUser($group, 'Petugas ' . $group);
            $this->actingAs($user)->get('admin/riwayat')->assertRedirectTo(site_url('admin/akses-ditolak'));
            $this->actingAs($user)->get('admin/riwayat/1')->assertRedirectTo(site_url('admin/akses-ditolak'));
        }
    }

    public function testGuestIsSentToSignIn(): void
    {
        $this->get('admin/riwayat')->assertRedirectTo(site_url('masuk'));
        $this->get('admin/riwayat/1')->assertRedirectTo(site_url('masuk'));
    }

    public function testFiltersNarrowTheList(): void
    {
        $admin = $this->makeUser('admin', 'Siti Aminah');
        $super = $this->makeUser('superadmin', 'Budi Santoso');
        $this->log(['user_id' => $admin->id, 'event' => 'password_reset', 'subject_type' => 'users', 'subject_id' => (string) $super->id, 'description' => 'Catatan-A', 'created_at' => '2027-01-05 08:00:00']);
        $this->log(['user_id' => $super->id, 'event' => 'settings_updated', 'subject_type' => 'settings', 'subject_id' => 'TwoFactor', 'description' => 'Catatan-B', 'created_at' => '2027-01-20 08:00:00']);
        $this->log(['user_id' => null, 'event' => 'updated', 'subject_type' => 'users', 'subject_id' => (string) $admin->id, 'description' => 'Catatan-C', 'created_at' => '2027-02-01 08:00:00']);

        $this->actingAs($admin);
        $see = function (string $query, array $visible): void {
            $this->assertInertia($this->get('admin/riwayat?' . $query), 'Riwayat/Index', function (array $props) use ($query, $visible): void {
                // Creating the two staff accounts logs rows of its own; only the test notes count here.
                $found = array_values(array_filter(array_column($props['entries']['data'], 'summary'), static fn (string $s): bool => str_starts_with($s, 'Catatan-')));
                sort($found);
                $this->assertSame($visible, $found, $query);
            });
        };

        $see('filter[pengguna]=' . $admin->id, ['Catatan-A']);
        $see('filter[pengguna]=sistem', ['Catatan-C']);
        $see('filter[kegiatan]=settings_updated', ['Catatan-B']);
        $see('filter[data]=users', ['Catatan-A', 'Catatan-C']);
        $see('filter[data]=users&id=' . $admin->id, ['Catatan-C']);
        $see('q=Catatan-B', ['Catatan-B']);
        $see('dari=2027-01-10&sampai=2027-01-31', ['Catatan-B']);
        $see('dari=2027-01-31&sampai=2027-01-10', ['Catatan-B']); // reversed range is swapped
        $see('sampai=2027-01-05', ['Catatan-A']);                  // end date includes the whole day
        $see('dari=31-01-2027', ['Catatan-A', 'Catatan-B', 'Catatan-C']); // bad date is ignored
        $see('filter[pengguna]=99999', ['Catatan-A', 'Catatan-B', 'Catatan-C']); // unknown value is ignored

        $this->assertInertia($this->get('admin/riwayat?filter[data]=users&id=' . $admin->id), 'Riwayat/Index', function (array $props): void {
            $this->assertSame('Pengguna · Siti Aminah', $props['subject']['label']);
            $this->assertSame(url_to('riwayat') . '?' . http_build_query(['filter' => ['data' => 'users']]), $props['subject']['clearUrl']);
        });

        $this->assertInertia($this->get('admin/riwayat?dari=2027-01-31&sampai=2027-01-10'), 'Riwayat/Index', function (array $props): void {
            $this->assertSame(['dari' => '2027-01-10', 'sampai' => '2027-01-31'], $props['range']);
        });
    }

    public function testOldFilterAddressesAreSentOn(): void
    {
        $this->actingAs($this->makeUser('admin', 'Siti Aminah'));

        $this->get('admin/riwayat?pengguna=sistem&kegiatan=updated&dari=2027-01-01')
            ->assertRedirectTo(url_to('riwayat') . '?' . http_build_query(['dari' => '2027-01-01', 'filter' => ['pengguna' => 'sistem', 'kegiatan' => 'updated']]));
    }

    public function testInvalidDateShowsAHint(): void
    {
        $this->assertInertia($this->actingAs($this->makeUser('admin', 'Siti Aminah'))->get('admin/riwayat?dari=2027-02-30'), 'Riwayat/Index', function (array $props): void {
            $this->assertTrue($props['dateInvalid']);
            $this->assertSame('', $props['range']['dari']);
            $this->assertSame(lang('Riwayat.dateInvalid'), $props['t']['Riwayat']['dateInvalid']);
        });
    }

    public function testListIsPaginatedOnTheServer(): void
    {
        $admin = $this->makeUser('admin', 'Siti Aminah');
        db_connect()->table('audit_logs')->truncate();

        for ($i = 1; $i <= 30; $i++) {
            $this->log(['user_id' => $admin->id, 'event' => 'updated', 'description' => sprintf('Baris-%02d', $i)]);
        }

        $this->actingAs($admin);

        $this->assertInertia($this->get('admin/riwayat?per_page=25'), 'Riwayat/Index', function (array $props): void {
            $this->assertCount(25, $props['entries']['data']);
            $this->assertSame('Baris-30', $props['entries']['data'][0]['summary']);
            $this->assertSame(30, $props['entries']['meta']['total']);
            $this->assertSame(2, $props['entries']['meta']['lastPage']);
        });

        $this->assertInertia($this->get('admin/riwayat?per_page=25&page=2'), 'Riwayat/Index', function (array $props): void {
            $this->assertSame(['Baris-05', 'Baris-04', 'Baris-03', 'Baris-02', 'Baris-01'], array_column($props['entries']['data'], 'summary'));
        });

        // A partial reload asks only for the rows.
        $partial = $this->withHeaders($this->inertiaHeaders(['X-Inertia-Partial-Component' => 'Riwayat/Index', 'X-Inertia-Partial-Data' => 'entries']))
            ->get('admin/riwayat?sort=waktu');
        $page = $this->inertiaPage($partial);
        $this->assertArrayNotHasKey('options', $page['props']);
        $this->assertSame('Baris-01', $page['props']['entries']['data'][0]['summary']);
    }

    public function testDetailShowsReadableOldAndNewValues(): void
    {
        $admin = $this->makeUser('admin', 'Siti Aminah');
        $id    = $this->log([
            'user_id'      => $admin->id,
            'event'        => 'user_roles_changed',
            'subject_type' => 'users',
            'subject_id'   => (string) $admin->id,
            'old_values'   => json_encode(['roles' => ['panitia'], 'password' => '[disembunyikan]']),
            'new_values'   => json_encode(['roles' => ['admin', 'panitia'], 'password' => '[disembunyikan]', 'extra' => ['a' => 1]]),
            'ip_address'   => '10.0.0.7',
            'url'          => 'http://localhost/admin/pengguna/1/ubah?x=1',
        ]);

        $this->assertInertia($this->actingAs($admin)->get('admin/riwayat/' . $id), 'Riwayat/Detail', function (array $props) use ($admin, $id): void {
            $this->assertSame('Detail Perubahan', $props['title']);
            $this->assertSame(lang('Riwayat.detailCrumb'), $props['breadcrumbs'][2]['label']);
            $this->assertSame(url_to('riwayat'), $props['breadcrumbs'][1]['url']);
            $this->assertSame($id, $props['entry']['id']);
            $this->assertSame('10.0.0.7', $props['entry']['ip']);
            $this->assertSame('/admin/pengguna/1/ubah', $props['entry']['page']);
            $this->assertSame('Pengguna · Siti Aminah', $props['entry']['subject']);
            $this->assertSame('Siti Aminah', $props['entry']['who']);

            $changes = array_column($props['changes'], null, 'field');
            $this->assertSame('Peran', $changes['roles']['label']);
            $this->assertSame('Panitia', $changes['roles']['old']);
            $this->assertSame('Admin Sekolah, Panitia', $changes['roles']['new']);
            $this->assertSame('(disembunyikan)', $changes['password']['new']);
            $this->assertNull($changes['extra']['old']);
            $this->assertSame('A: 1', $changes['extra']['new']);

            $this->assertSame(url_to('riwayat') . '?' . http_build_query(['filter' => ['data' => 'users'], 'id' => (string) $admin->id]), $props['links']['subjectHistory']);
            $this->assertSame(url_to('pengguna.ubah', $admin->id), $props['links']['openSubject']);
        });

        $this->assertStringNotContainsString('[disembunyikan]', (string) $this->get('admin/riwayat/' . $id)->response()->getBody());
    }

    public function testMissingEntryIsNotFound(): void
    {
        $result = $this->actingAs($this->makeUser('admin', 'Siti Aminah'))->get('admin/riwayat/999999');

        $result->assertStatus(404);
        $result->assertSee(lang('App.notFoundTitle'));
    }

    public function testPresenterFallsBackForUnknownKeys(): void
    {
        $presenter = new AuditPresenter(['admin' => 'Admin Sekolah']);

        $this->assertSame('Something new', $presenter->eventLabel('something_new'));
        $this->assertSame('Akun dinonaktifkan', $presenter->eventLabel('user_deactivated'));
        $this->assertSame('Nilai baru', $presenter->fieldLabel('nilai_baru'));
        $this->assertSame('(kosong)', $presenter->format('name', ''));
        $this->assertSame('Ya', $presenter->format('active', true));
        $this->assertSame('Tidak', $presenter->format('active', '0'));
        $this->assertSame('Data baru berisi Email', $presenter->summary(['event' => 'created', 'new_values' => json_encode(['email' => 'a@b.c'])]));
        $this->assertSame('Admin Sekolah', $presenter->format('roles', ['admin']));
        $this->assertSame('A: 1', $presenter->format('extra', ['a' => 1]));
        $this->assertSame('Nama: Budi; Peran: Admin Sekolah', $presenter->format('extra', ['name' => 'Budi', 'roles' => ['admin']]));
        $this->assertSame('Mengubah Nama, Email, Website dan 1 lainnya', $presenter->summary([
            'event'      => 'updated',
            'new_values' => json_encode(['name' => 'x', 'email' => 'y', 'website' => 'z', 'phone' => 'w']),
        ]));
    }
}
