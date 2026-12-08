<?php

declare(strict_types=1);

use App\Models\UserModel;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Modules\Pengguna\Controllers\Pengguna;
use PragmaRX\Google2FA\Google2FA;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;

/**
 * Staff account management (/admin/pengguna).
 *
 * @internal
 */
final class PenggunaTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;

    protected $namespace;
    protected $refresh = true;

    private function makeUser(string $username, ?string $group): User
    {
        $users = model(UserModel::class, false);
        $users->save(new User(['username' => $username, 'email' => $username . '@example.test', 'password' => 'Rahasia-Kuat-2027', 'full_name' => ucfirst($username) . ' Test']));
        $user = $users->findById($users->getInsertID());

        if ($group !== null) {
            $user->addGroup($group);
        }

        $user->activate();

        return $user;
    }

    public function testListNeedsPermission(): void
    {
        $this->get('admin/pengguna')->assertRedirectTo(site_url('masuk'));
        $this->actingAs($this->makeUser('panitia1', 'panitia'))->get('admin/pengguna')->assertRedirectTo(site_url('admin/akses-ditolak'));
        $this->actingAs($this->makeUser('bendahara1', 'bendahara'))->get('admin/pengguna/tambah')->assertRedirectTo(site_url('admin/akses-ditolak'));
    }

    public function testAdminSeesListAndCanSearch(): void
    {
        $admin = $this->makeUser('admin1', 'admin');
        $siti  = $this->makeUser('siti', 'panitia');
        $siti->addGroup('bendahara');
        $this->makeUser('joko', 'admin');

        $names = static fn (array $props): array => array_column($props['users']['data'], 'name');

        $this->assertInertia($this->actingAs($admin)->get('admin/pengguna?q=siti'), 'Pengguna/Index', function (array $props) use ($names): void {
            $this->assertSame(['Siti Test'], $names($props));
            $row = $props['users']['data'][0];
            $this->assertEqualsCanonicalizing([['key' => 'panitia', 'title' => 'Panitia'], ['key' => 'bendahara', 'title' => 'Bendahara']], $row['roles']);
            $this->assertTrue($row['active']);
            $this->assertFalse($row['twoFactor']);
            $this->assertSame('siti', $props['users']['meta']['q']);
            $this->assertTrue($props['canCreate']);
            $this->assertSame(site_url('admin/pengguna/tambah'), $props['createUrl']);
            $this->assertContains(['value' => 'petugas_tes', 'label' => 'Petugas Tes'], $props['roles']);
            $this->assertSame('Pengguna', $props['breadcrumbs'][1]['label']);
        });

        $this->assertInertia($this->actingAs($admin)->get('admin/pengguna?filter[peran]=admin&sort=-nama'), 'Pengguna/Index', function (array $props) use ($names): void {
            $this->assertSame(['Joko Test', 'Admin1 Test'], $names($props));
        });

        $this->assertInertia($this->actingAs($admin)->get('admin/pengguna?q=siti@example'), 'Pengguna/Index', function (array $props) use ($names): void {
            $this->assertSame(['Siti Test'], $names($props));
        });
    }

    public function testListFiltersByStatus(): void
    {
        $admin = $this->makeUser('admin1', 'admin');
        $this->makeUser('budi', 'panitia')->ban('x');

        $this->assertInertia($this->actingAs($admin)->get('admin/pengguna?filter[status]=nonaktif'), 'Pengguna/Index', function (array $props): void {
            $this->assertSame(['Budi Test'], array_column($props['users']['data'], 'name'));
            $this->assertFalse($props['users']['data'][0]['active']);
        });

        $this->assertInertia($this->actingAs($admin)->get('admin/pengguna?filter[status]=aktif'), 'Pengguna/Index', function (array $props): void {
            $this->assertSame(['Admin1 Test'], array_column($props['users']['data'], 'name'));
            $this->assertTrue($props['users']['data'][0]['self']);
        });
    }

    public function testFormPagesRenderInReact(): void
    {
        $admin = $this->makeUser('admin1', 'admin');
        $staff = $this->makeUser('budi', 'panitia');
        $staff->addPermission('wawancara.view', 'wawancara.edit');

        $this->assertInertia($this->actingAs($admin)->get('admin/pengguna/tambah'), 'Pengguna/Form', function (array $props): void {
            $this->assertNull($props['user']);
            // Super Admin is not offered to Admin Sekolah.
            $this->assertNotContains('superadmin', array_column($props['roleOptions'], 'key'));
            $this->assertSame(['admin', 'panitia', 'bendahara', 'pimpinan', 'petugas_perlengkapan', 'petugas_tes'], array_column($props['roleOptions'], 'key'));
            $this->assertSame(site_url('admin/pengguna/tambah'), $props['links']['save']);
            $this->assertSame('', $props['interview']);
        });

        $this->assertInertia($this->actingAs($admin)->get("admin/pengguna/{$staff->id}/ubah"), 'Pengguna/Form', function (array $props) use ($staff): void {
            $this->assertSame($staff->id, $props['user']['id']);
            $this->assertFalse($props['user']['self']);
            $this->assertSame(['panitia'], $props['selected']);
            $this->assertSame('edit', $props['interview']);
            $this->assertSame(site_url("admin/pengguna/{$staff->id}/nonaktifkan"), $props['links']['deactivate']);
            $this->assertSame('Ubah', $props['breadcrumbs'][2]['label']);
            $this->assertSame(site_url('admin/profil'), $props['urls']['profile']);
        });
    }

    public function testSuperAdminIsOfferedTheSuperAdminRole(): void
    {
        $this->assertInertia($this->actingAs($this->makeUser('super1', 'superadmin'))->get('admin/pengguna/tambah'), 'Pengguna/Form', function (array $props): void {
            $this->assertSame('superadmin', $props['roleOptions'][0]['key']);
            $this->assertFalse($props['roleOptions'][0]['locked']);
        });
    }

    public function testInterviewPermissionIsGrantedPerUser(): void
    {
        $admin = $this->makeUser('admin1', 'admin');
        $staff = $this->makeUser('budi', 'panitia');
        $post  = ['full_name' => 'Budi Test', 'username' => 'budi', 'email' => 'budi@example.test', 'roles' => ['panitia']];

        $this->actingAs($admin)->post("admin/pengguna/{$staff->id}/ubah", $post + ['wawancara' => 'edit'])->assertRedirect();
        $user = model(UserModel::class, false)->findById($staff->id);
        $this->assertEqualsCanonicalizing(['wawancara.view', 'wawancara.edit'], $user->getPermissions());
        $this->assertTrue($user->can('wawancara.edit'));
        $this->seeInDatabase('audit_logs', ['event' => 'user_permissions_changed', 'subject_id' => $staff->id]);

        $this->actingAs($admin)->post("admin/pengguna/{$staff->id}/ubah", $post + ['wawancara' => 'view'])->assertRedirect();
        $this->assertSame(['wawancara.view'], model(UserModel::class, false)->findById($staff->id)->getPermissions());

        $this->actingAs($admin)->post("admin/pengguna/{$staff->id}/ubah", $post + ['wawancara' => ''])->assertRedirect();
        $this->assertSame([], model(UserModel::class, false)->findById($staff->id)->getPermissions());

        $this->actingAs($admin)->post("admin/pengguna/{$staff->id}/ubah", $post + ['wawancara' => 'semua'])->assertSessionHas('errors');
        $this->assertArrayHasKey('wawancara', $_SESSION['errors']);

        // No role carries it, not even Super Admin (D-130).
        $this->assertFalse($this->makeUser('super1', 'superadmin')->can('wawancara.view'));
    }

    public function testNewUserCanGetTheInterviewPermissionAndSeveralRoles(): void
    {
        $this->actingAs($this->makeUser('admin1', 'admin'))->post('admin/pengguna/tambah', [
            'full_name' => 'Rina Kartika',
            'username'  => 'rina',
            'email'     => 'rina@example.test',
            'roles'     => ['panitia', 'petugas_tes'],
            'wawancara' => 'view',
        ])->assertRedirect();

        $user = model(UserModel::class, false)->findByCredentials(['email' => 'rina@example.test']);
        $this->assertEqualsCanonicalizing(['panitia', 'petugas_tes'], $user->getGroups());
        $this->assertSame(['wawancara.view'], $user->getPermissions());
    }

    public function testOwnRolesAndInterviewAccessStayAsTheyAre(): void
    {
        $admin = $this->makeUser('admin1', 'admin');

        $this->actingAs($admin)->post("admin/pengguna/{$admin->id}/ubah", [
            'full_name' => 'Admin Satu', 'username' => 'admin1', 'email' => 'admin1@example.test', 'roles' => ['panitia'], 'wawancara' => 'edit',
        ])->assertRedirect();

        $user = model(UserModel::class, false)->findById($admin->id);
        $this->assertSame('Admin Satu', $user->full_name);
        $this->assertSame(['admin'], $user->getGroups());
        $this->assertSame([], $user->getPermissions());
    }

    public function testLastActiveSuperAdminKeepsTheRole(): void
    {
        // An Admin Sekolah with the Super Admin management permission given to them directly.
        $admin = $this->makeUser('admin1', 'admin');
        $admin->addPermission('pengguna.kelola-admin');
        $super = $this->makeUser('super1', 'superadmin');
        $post  = ['full_name' => 'Super Satu', 'username' => 'super1', 'email' => 'super1@example.test', 'roles' => ['admin']];

        $this->actingAs($admin)->post("admin/pengguna/{$super->id}/ubah", $post)->assertSessionHas('errors');
        $this->assertSame(lang('Pengguna.lastSuperAdmin'), $_SESSION['errors']['roles']);
        $this->actingAs($admin)->post("admin/pengguna/{$super->id}/nonaktifkan")->assertSessionHas('error', lang('Pengguna.lastSuperAdmin'));
        $this->assertFalse(model(UserModel::class, false)->findById($super->id)->isBanned());

        // With a second active Super Admin both are allowed.
        $this->makeUser('super2', 'superadmin');
        $_SESSION = [];
        $this->actingAs($admin)->post("admin/pengguna/{$super->id}/ubah", $post)->assertRedirectTo(site_url("admin/pengguna/{$super->id}/ubah"));
        $this->assertSame(['admin'], model(UserModel::class, false)->findById($super->id)->getGroups());
    }

    public function testAdminCreatesUserWithTemporaryPassword(): void
    {
        $admin  = $this->makeUser('admin1', 'admin');
        $result = $this->actingAs($admin)->post('admin/pengguna/tambah', [
            'full_name' => 'Rina Kartika',
            'username'  => 'rina',
            'email'     => 'rina@example.test',
            'roles'     => ['panitia'],
        ]);

        $result->assertRedirect();
        $result->assertSessionHas('temp_password');

        $user = model(UserModel::class, false)->findByCredentials(['email' => 'rina@example.test']);
        $this->assertInstanceOf(User::class, $user);
        $this->assertEqualsCanonicalizing(['panitia'], $user->getGroups());
        $this->assertTrue($user->requiresPasswordReset());
        $this->assertTrue(service('passwords')->verify($_SESSION['temp_password'], $user->password_hash));
    }

    public function testAdminCannotAssignProtectedRoles(): void
    {
        $admin = $this->makeUser('admin1', 'admin');
        $this->actingAs($admin)->post('admin/pengguna/tambah', [
            'full_name' => 'Coba Super',
            'username'  => 'cobasuper',
            'email'     => 'cobasuper@example.test',
            'roles'     => ['superadmin'],
        ])->assertSessionHas('errors');

        $this->assertNull(model(UserModel::class, false)->findByCredentials(['email' => 'cobasuper@example.test']));
    }

    public function testAdminCannotEditSuperAdmin(): void
    {
        $admin = $this->makeUser('admin1', 'admin');
        $super = $this->makeUser('super1', 'superadmin');

        $this->actingAs($admin)->get("admin/pengguna/{$super->id}/ubah")->assertRedirectTo(site_url('admin/pengguna'));
        $this->actingAs($admin)->post("admin/pengguna/{$super->id}/nonaktifkan")->assertRedirectTo(site_url('admin/pengguna'));

        $this->assertFalse(model(UserModel::class, false)->findById($super->id)->isBanned());
    }

    public function testAdminCanCreateAndManageAnotherAdmin(): void
    {
        $admin = $this->makeUser('admin1', 'admin');
        $this->actingAs($admin)->post('admin/pengguna/tambah', [
            'full_name' => 'Admin Kedua',
            'username'  => 'admin2',
            'email'     => 'admin2@example.test',
            'roles'     => ['admin'],
        ])->assertRedirect();

        $second = model(UserModel::class, false)->findByCredentials(['email' => 'admin2@example.test']);
        $this->assertSame(['admin'], $second->getGroups());

        $this->withSession()->get("admin/pengguna/{$second->id}/ubah")->assertOK();
        $this->withSession()->post("admin/pengguna/{$second->id}/nonaktifkan")->assertRedirectTo(site_url("admin/pengguna/{$second->id}/ubah"));
        $this->assertTrue(model(UserModel::class, false)->findById($second->id)->isBanned());
    }

    public function testSuperAdminCanManageAdmins(): void
    {
        $super = $this->makeUser('super1', 'superadmin');
        $admin = $this->makeUser('admin1', 'admin');

        $result = $this->actingAs($super)->post("admin/pengguna/{$admin->id}/ubah", [
            'full_name' => 'Admin Baru',
            'username'  => 'admin1',
            'email'     => 'admin1@example.test',
            'roles'     => ['admin', 'panitia'],
        ]);

        $result->assertRedirectTo(site_url("admin/pengguna/{$admin->id}/ubah"));
        $user = model(UserModel::class, false)->findById($admin->id);
        $this->assertSame('Admin Baru', $user->full_name);
        $this->assertEqualsCanonicalizing(['admin', 'panitia'], $user->getGroups());
    }

    public function testEditKeepsLockedRolesAndChangesEmail(): void
    {
        $admin = $this->makeUser('admin1', 'admin');
        $staff = $this->makeUser('budi', 'panitia');

        $this->actingAs($admin)->post("admin/pengguna/{$staff->id}/ubah", [
            'full_name' => 'Budi Baru',
            'username'  => 'budi',
            'email'     => 'budi.baru@example.test',
            'roles'     => ['panitia'],
        ])->assertRedirect();

        $user = model(UserModel::class, false)->findById($staff->id);
        $this->assertSame(['panitia'], $user->getGroups());
        $this->assertSame('budi.baru@example.test', $user->email);
    }

    public function testDuplicateEmailIsRejected(): void
    {
        $admin = $this->makeUser('admin1', 'admin');
        $this->makeUser('siti', 'panitia');

        $result = $this->actingAs($admin)->post('admin/pengguna/tambah', [
            'full_name' => 'Siti Lain',
            'username'  => 'sitilain',
            'email'     => 'siti@example.test',
            'roles'     => ['panitia'],
        ]);

        $result->assertSessionHas('errors');
        $this->assertArrayHasKey('email', $_SESSION['errors']);
    }

    public function testDeactivateAndActivate(): void
    {
        $admin = $this->makeUser('admin1', 'admin');
        $staff = $this->makeUser('budi', 'panitia');

        $this->actingAs($admin)->post("admin/pengguna/{$staff->id}/nonaktifkan")->assertRedirect();
        $this->assertTrue(model(UserModel::class, false)->findById($staff->id)->isBanned());
        $this->seeInDatabase('audit_logs', ['event' => 'user_deactivated', 'subject_id' => $staff->id]);

        $this->post("admin/pengguna/{$staff->id}/aktifkan")->assertRedirect();
        $this->assertFalse(model(UserModel::class, false)->findById($staff->id)->isBanned());
    }

    public function testCannotDeactivateSelf(): void
    {
        $admin = $this->makeUser('admin1', 'admin');

        $this->actingAs($admin)->post("admin/pengguna/{$admin->id}/nonaktifkan")->assertSessionHas('error');
        $this->assertFalse(model(UserModel::class, false)->findById($admin->id)->isBanned());
    }

    public function testResetPasswordForcesChange(): void
    {
        $admin = $this->makeUser('admin1', 'admin');
        $staff = $this->makeUser('budi', 'panitia');

        $this->actingAs($admin)->post("admin/pengguna/{$staff->id}/atur-ulang-kata-sandi")->assertSessionHas('temp_password');
        $this->seeInDatabase('audit_logs', ['event' => 'password_reset', 'subject_id' => $staff->id]);

        // The page after the redirect shows it once.
        $this->assertInertia($this->withSession()->get("admin/pengguna/{$staff->id}/ubah"), 'Pengguna/Form', function (array $props): void {
            $this->assertMatchesRegularExpression('/\A[a-zA-Z2-9]{4}-[a-zA-Z2-9]{4}-[a-zA-Z2-9]{4}\z/', $props['tempPassword']);
        });

        $user = model(UserModel::class, false)->findById($staff->id);
        $this->assertTrue($user->requiresPasswordReset());
        $this->assertFalse(service('passwords')->verify('Rahasia-Kuat-2027', $user->password_hash));
    }

    public function testSwitchingOffTwoFactorIsAudited(): void
    {
        $admin = $this->makeUser('admin1', 'admin');
        $staff = $this->makeUser('budi', 'panitia');
        $setup = service('twoFactor')->beginSetup((int) $staff->id, 'budi');
        service('twoFactor')->confirmSetup((int) $staff->id, (new Google2FA())->getCurrentOtp($setup['secret']));

        $this->actingAs($admin)->post("admin/pengguna/{$staff->id}/matikan-dua-langkah")->assertRedirectTo(site_url("admin/pengguna/{$staff->id}/ubah"));
        $this->assertFalse(service('twoFactor')->isEnabled((int) $staff->id));
        $this->seeInDatabase('audit_logs', ['event' => '2fa_disabled', 'subject_id' => $staff->id]);
    }

    public function testTemporaryPasswordFormat(): void
    {
        $this->assertMatchesRegularExpression('/\A[a-zA-Z2-9]{4}-[a-zA-Z2-9]{4}-[a-zA-Z2-9]{4}\z/', Pengguna::temporaryPassword());
    }
}
