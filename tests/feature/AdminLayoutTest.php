<?php

declare(strict_types=1);

use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Pendaftaran\PendaftaranFixtures;
use Tests\Support\ViewerAccounts;

/**
 * "Akses ditolak" (`admin/akses-ditolak`, where Shield sends a user without the permission a page needs): the React
 * error page `App/Error` with status 403 for every staff role of D-130, on a full page load and on an Inertia visit.
 * The old PHP dashboard layout with its bottom bar is gone (D-137, overhaul stage 10).
 *
 * @internal
 */
final class AdminLayoutTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;
    use PendaftaranFixtures;
    use ViewerAccounts;

    protected $namespace;
    protected $refresh = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resetVisitor();
    }

    protected function tearDown(): void
    {
        $this->forgetPendaftaranSettings();
        $this->resetVisitor();
        parent::tearDown();
    }

    public function testEveryStaffRoleGetsTheReact403Page(): void
    {
        foreach (['admin', 'panitia', 'bendahara', 'pimpinan', 'petugas_tes', 'petugas_perlengkapan'] as $group) {
            $result = $this->actingAs($this->makeUser($group))->get('admin/akses-ditolak');

            $result->assertStatus(403);
            $page = $this->inertiaPage($result);
            $this->assertSame('App/Error', $page['component'], $group);
            $this->assertSame(403, $page['props']['status'], $group);
            $result->assertDontSee('nav-bawah');
        }
    }

    public function testInertiaVisitGetsTheSamePage(): void
    {
        $result = $this->actingAs($this->viewer('kehadiran', ['dasbor.view', 'tes.kehadiran']))
            ->withHeaders($this->inertiaHeaders())
            ->get('admin/akses-ditolak');

        $result->assertStatus(403);
        $this->assertSame('App/Error', $this->inertiaPage($result)['component']);
    }

    public function testGuestIsSentToSignIn(): void
    {
        $this->get('admin/akses-ditolak')->assertRedirectTo(site_url('masuk'));
    }
}
