<?php

declare(strict_types=1);

use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Modules\Kartu\Controllers\Daftar;
use Modules\Kartu\Services\CardTokenService;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Kartu\KartuFixtures;
use Tests\Support\ViewerAccounts;

/**
 * Staff card list /admin/kartu (overhaul stage 8, React page Kartu/Daftar): registrations of the current year
 * with their card, search by number, name or card code (no scan recorded), renew and permissions.
 *
 * @internal
 */
final class KartuDaftarTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;
    use KartuFixtures;
    use ViewerAccounts;

    protected $namespace;
    protected $refresh = true;

    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
        $this->resetServices();
        service('routes')->loadRoutes();
    }

    /**
     * @param array<string, mixed> $props
     *
     * @return list<string>
     */
    private static function names(array $props): array
    {
        return array_column($props['cards']['data'], 'name');
    }

    public function testListShowsCardsOfTheCurrentYear(): void
    {
        $first   = $this->makeApplicant();
        $second  = $this->makeApplicant(['status' => 'cancelled']);
        $oldYear = $this->makeAcademicYear('2025/2026');
        $this->makeApplicant(['academic_year' => '2025/2026', 'wave_id' => $this->makeWave(['academic_year_id' => $oldYear])]);
        $panitia = $this->makeUser('panitia');
        $panitia->activate();
        (new CardTokenService())->tokenFor((int) $first['id']);
        db_connect()->table('card_tokens')->where('registration_id', $first['id'])->update(['created_at' => '2027-01-06 09:00:00', 'last_seen_at' => '2027-01-07 10:30:00']);

        $this->assertInertia($this->actingAs($panitia)->get('admin/kartu'), 'Kartu/Daftar', function (array $props) use ($first, $second): void {
            $this->assertSame([$first['full_name'], $second['full_name']], self::names($props));
            $row = $props['cards']['data'][0];
            $this->assertSame($first['registration_number'], $row['number']);
            $this->assertSame('Kelas Reguler', $row['className']);
            $this->assertSame('6 Januari 2027', $row['card']['since']);
            $this->assertStringStartsWith('7 Januari 2027', $row['card']['lastSeen']);
            $this->assertFalse($row['cancelled']);
            $this->assertSame(site_url('admin/pendaftar/' . $first['id'] . '/kartu'), $row['links']['print']);
            $this->assertSame(site_url('admin/pendaftar/' . $first['id'] . '/kartu/baru'), $row['links']['renew']);
            $this->assertSame(site_url('admin/pendaftar/' . $first['id']), $row['links']['detail']);

            $cancelled = $props['cards']['data'][1];
            $this->assertTrue($cancelled['cancelled']);
            $this->assertNull($cancelled['card']);
            $this->assertNull($cancelled['links']['print']);
            $this->assertNull($cancelled['links']['renew']);
            $this->assertNull($props['codeMatch']);
            $this->assertSame('Daftar Kartu', $props['title']);
        });

        $this->assertInertia($this->actingAs($panitia)->get('admin/kartu?filter[kartu]=belum'), 'Kartu/Daftar', function (array $props) use ($second): void {
            $this->assertSame([$second['full_name']], self::names($props));
        });
        $this->assertInertia($this->actingAs($panitia)->get('admin/kartu?filter[kartu]=aktif&filter[gelombang]=' . $first['wave_id']), 'Kartu/Daftar', function (array $props) use ($first): void {
            $this->assertSame([$first['full_name']], self::names($props));
        });
        $this->assertInertia($this->actingAs($panitia)->get('admin/kartu?filter[gelombang]=' . $second['wave_id'] . '&filter[kelas]=' . $this->regularClassId()), 'Kartu/Daftar', function (array $props) use ($second): void {
            $this->assertSame([$second['full_name']], self::names($props));
        });
    }

    public function testSearchByNumberNameAndCardCode(): void
    {
        $first   = $this->makeApplicant(['full_name' => 'Siti Aminah', 'name_key' => 'siti aminah']);
        $second  = $this->makeApplicant();
        $panitia = $this->makeUser('panitia');
        $panitia->activate();
        $service = new CardTokenService();
        $token   = $service->tokenFor((int) $second['id']);

        $this->assertInertia($this->actingAs($panitia)->get('admin/kartu?q=' . $second['registration_number']), 'Kartu/Daftar', function (array $props) use ($second): void {
            $this->assertSame([$second['full_name']], self::names($props));
        });
        $this->assertInertia($this->actingAs($panitia)->get('admin/kartu?q=aminah'), 'Kartu/Daftar', function (array $props) use ($first): void {
            $this->assertSame([$first['full_name']], self::names($props));
        });

        // The whole address from the QR, or the bare code: the owner, and the box keeps what was typed.
        $address = site_url('kartu/' . $token);
        $this->assertInertia($this->actingAs($panitia)->get('admin/kartu?q=' . rawurlencode($address)), 'Kartu/Daftar', function (array $props) use ($second, $address): void {
            $this->assertSame([$second['full_name']], self::names($props));
            $this->assertSame('active', $props['codeMatch']);
            $this->assertSame($address, $props['cards']['meta']['q']);
        });
        $this->assertInertia($this->actingAs($panitia)->get('admin/kartu?q=' . $token), 'Kartu/Daftar', function (array $props) use ($second): void {
            $this->assertSame([$second['full_name']], self::names($props));
        });
        // A lookup is not a scan.
        $this->seeInDatabase('card_tokens', ['token' => $token, 'last_seen_at' => null]);

        $service->renew((int) $second['id'], (int) $panitia->id);
        $this->assertInertia($this->actingAs($panitia)->get('admin/kartu?q=' . $token), 'Kartu/Daftar', function (array $props) use ($second): void {
            $this->assertSame([$second['full_name']], self::names($props));
            $this->assertSame('revoked', $props['codeMatch']);
        });

        $this->assertInertia($this->actingAs($panitia)->get('admin/kartu?q=' . str_repeat('x', 43)), 'Kartu/Daftar', function (array $props): void {
            $this->assertSame([], self::names($props));
            $this->assertSame('unknown', $props['codeMatch']);
        });
    }

    public function testCardCodeIsRecognised(): void
    {
        $token = CardTokenService::generate();

        $this->assertSame($token, Daftar::cardCode($token));
        $this->assertSame($token, Daftar::cardCode('https://spmb.example.sch.id/kartu/' . $token));
        $this->assertSame($token, Daftar::cardCode(' http://localhost:8080/kartu/' . $token . '?x=1 '));
        $this->assertNull(Daftar::cardCode('PMB-2027-0001'));
        $this->assertNull(Daftar::cardCode('Ahmad Fauzi'));
    }

    public function testRenewFromTheListGoesBack(): void
    {
        $applicant = $this->makeApplicant();
        $panitia   = $this->makeUser('panitia');
        $panitia->activate();
        $old = (new CardTokenService())->tokenFor((int) $applicant['id']);

        $result = $this->actingAs($panitia)->withSession(['_ci_previous_url' => site_url('admin/kartu')])->post('admin/pendaftar/' . $applicant['id'] . '/kartu/baru');
        $result->assertRedirectTo(site_url('admin/kartu'));
        $result->assertSessionHas('message', lang('Kartu.renewed'));
        $this->assertTrue((new CardTokenService())->isRevoked($old));
    }

    public function testPermissions(): void
    {
        $this->get('admin/kartu')->assertRedirectTo(site_url('masuk'));

        foreach (['pimpinan', 'bendahara', 'petugas_tes'] as $group) {
            $user = $this->makeUser($group);
            $user->activate();
            $this->actingAs($user)->get('admin/kartu')->assertRedirectTo(site_url('admin/akses-ditolak'));
        }

        // Card printing without the applicant list: no link to the registration page.
        $this->makeApplicant();
        $printer = $this->viewer('pencetak', ['dasbor.view', 'kartu.cetak']);
        $this->assertInertia($this->actingAs($printer)->get('admin/kartu'), 'Kartu/Daftar', function (array $props): void {
            $this->assertNull($props['cards']['data'][0]['links']['detail']);
            $this->assertNotNull($props['cards']['data'][0]['links']['print']);
        });

        $admin = $this->makeUser('admin');
        $admin->activate();
        $this->assertInertia($this->actingAs($admin)->get('admin/kartu'), 'Kartu/Daftar');
    }
}
