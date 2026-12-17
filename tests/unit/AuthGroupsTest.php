<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;
use Config\AuthGroups;

/**
 * @internal
 */
final class AuthGroupsTest extends CIUnitTestCase
{
    private AuthGroups $config;

    protected function setUp(): void
    {
        parent::setUp();

        $this->config = config('AuthGroups');
    }

    public function testEveryGroupHasAMatrixEntry(): void
    {
        $this->assertSame([], array_diff(array_keys($this->config->groups), array_keys($this->config->matrix)));
        $this->assertSame([], array_diff(array_keys($this->config->matrix), array_keys($this->config->groups)));
    }

    public function testMatrixOnlyUsesDeclaredPermissions(): void
    {
        $scopes = array_unique(array_map(
            static fn (string $key): string => explode('.', $key)[0],
            array_keys($this->config->permissions),
        ));

        foreach ($this->config->matrix as $group => $permissions) {
            foreach ($permissions as $permission) {
                if (str_ends_with($permission, '.*')) {
                    $this->assertContains(substr($permission, 0, -2), $scopes, "{$group}: unknown scope {$permission}");
                } else {
                    $this->assertArrayHasKey($permission, $this->config->permissions, "{$group}: unknown permission {$permission}");
                }
            }
        }
    }

    public function testSuperAdminCoversEveryScope(): void
    {
        $scopes = array_unique(array_map(
            static fn (string $key): string => explode('.', $key)[0] . '.*',
            array_keys($this->config->permissions),
        ));
        $perUser = array_map(static fn (string $scope): string => $scope . '.*', AuthGroups::PER_USER_SCOPES);

        $this->assertSame([], array_values(array_diff($scopes, $this->config->matrix['superadmin'], $perUser)));
    }

    public function testOnlySuperAdminManagesAdminsAndSystem(): void
    {
        foreach ($this->config->matrix as $group => $permissions) {
            if ($group === 'superadmin') {
                continue;
            }

            $this->assertNotContains('sistem.*', $permissions, $group);
            $this->assertNotContains('pengguna.*', $permissions, $group);
            $this->assertNotContains('pengguna.kelola-admin', $permissions, $group);
        }
    }

    /**
     * Phase 2 (registration) permissions: who may do what (docs/phase-2-plan.md).
     */
    public function testRegistrationPermissions(): void
    {
        $holders = function (string $permission): array {
            $scope = explode('.', $permission)[0] . '.*';

            return array_keys(array_filter(
                $this->config->matrix,
                static fn (array $list): bool => in_array($permission, $list, true) || in_array($scope, $list, true),
            ));
        };

        $this->assertSame(['superadmin', 'admin'], $holders('referensi.kelola'));
        $this->assertSame(['superadmin', 'admin'], $holders('pengaturan.pendaftaran'));
        $this->assertSame(['superadmin', 'admin', 'panitia'], $holders('pendaftar.create'));
        $this->assertSame(['superadmin', 'admin', 'panitia'], $holders('pendaftar.verifikasi'));
        $this->assertSame(['superadmin', 'admin', 'panitia'], $holders('kartu.cetak'));
        $this->assertSame(['superadmin', 'admin'], $holders('pendaftar.delete'));

        // D-051: Panitia also records test attendance, re-registration and uniform pickup; settings stay with Admin Sekolah.
        $this->assertSame(['superadmin', 'admin', 'panitia'], $holders('daftar-ulang.proses'));
        // D-160: lists for Panitia and Pimpinan too; exceptions and reopening only Admin Sekolah.
        $this->assertSame(['superadmin', 'admin', 'panitia', 'pimpinan'], $holders('daftar-ulang.view'));
        $this->assertSame(['superadmin', 'admin'], $holders('daftar-ulang.setujui'));
        $this->assertSame(['superadmin', 'admin', 'panitia', 'petugas_perlengkapan'], $holders('perlengkapan.serahkan'));
        $this->assertNotContains('tes.atur', $this->config->matrix['panitia']);
        $this->assertNotContains('pengaturan.pendaftaran', $this->config->matrix['panitia']);
    }

    /**
     * D-130: the staff roles (plus the developer's Super Admin); current users keep admin/panitia.
     */
    public function testRolesOfD130(): void
    {
        $this->assertSame(
            ['superadmin', 'admin', 'panitia', 'bendahara', 'pimpinan', 'petugas_perlengkapan', 'petugas_tes'],
            array_keys($this->config->groups),
        );
        $this->assertSame('panitia', $this->config->defaultGroup);
    }

    /**
     * D-126, D-130: the interview permission is in no role, not even Super Admin; it is granted per user.
     */
    public function testInterviewPermissionIsInNoRole(): void
    {
        $this->assertArrayHasKey('wawancara.view', $this->config->permissions);
        $this->assertArrayHasKey('wawancara.edit', $this->config->permissions);

        foreach ($this->config->matrix as $group => $permissions) {
            foreach ($permissions as $permission) {
                $this->assertStringStartsNotWith('wawancara.', $permission, $group);
            }
        }
    }

    /**
     * D-130: what the new roles may do.
     */
    public function testNewRolePermissions(): void
    {
        $holders = function (string $permission): array {
            $scope = explode('.', $permission)[0] . '.*';

            return array_keys(array_filter(
                $this->config->matrix,
                static fn (array $list): bool => in_array($permission, $list, true) || in_array($scope, $list, true),
            ));
        };

        $this->assertSame(['superadmin', 'admin', 'bendahara'], $holders('pembayaran.terima'));
        $this->assertSame(['superadmin', 'admin', 'bendahara', 'pimpinan'], $holders('laporan.keuangan'));
        $this->assertSame(['superadmin', 'admin', 'petugas_perlengkapan'], $holders('perlengkapan.stok'));
        $this->assertSame(['superadmin', 'admin', 'panitia', 'petugas_tes'], $holders('nilai.input'));
        $this->assertSame(['superadmin', 'admin', 'panitia', 'petugas_tes'], $holders('tes.kehadiran'));

        // Pimpinan reads only: no permission that changes data.
        foreach ($this->config->matrix['pimpinan'] as $permission) {
            $this->assertContains($permission, ['dasbor.view', 'pendaftar.view', 'laporan.view', 'laporan.export', 'laporan.keuangan', 'analitik.view', 'daftar-ulang.view'], $permission);
        }

        // Petugas Tes and Petugas Perlengkapan do not see applicant records or settings.
        foreach (['petugas_tes', 'petugas_perlengkapan'] as $group) {
            $this->assertNotContains('pendaftar.view', $this->config->matrix[$group], $group);
            $this->assertNotContains('pengaturan.*', $this->config->matrix[$group], $group);
        }
    }

    public function testDefaultGroupExists(): void
    {
        $this->assertArrayHasKey($this->config->defaultGroup, $this->config->groups);
    }
}
