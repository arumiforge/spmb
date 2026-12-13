<?php

declare(strict_types=1);

use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;
use Modules\Kartu\Services\CardTokenService;
use Modules\Pendaftaran\Models\RegistrationModel;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Tes\TesFixtures;
use Tests\Support\ViewerAccounts;

/**
 * Test attendance pages in React (overhaul stage 9; FR-TEST-03, D-061, D-064, "selesai" from D-123): the
 * session list, "Cari peserta", the session roster with scanning, each record action (audited, test_status
 * follows), "mark the rest absent", moving a walk-in here, and the roles (D-130).
 *
 * @internal
 */
final class TesKehadiranTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;
    use TesFixtures;
    use ViewerAccounts;

    protected $namespace;
    protected $refresh = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fresh();
    }

    protected function tearDown(): void
    {
        $this->fresh();
        parent::tearDown();
    }

    private function fresh(): void
    {
        $_SESSION = [];
        Services::resetSingle('auth');
    }

    private function staff(string $group): User
    {
        $user = $this->makeStaff($group);
        $user->activate();

        return $user;
    }

    /**
     * A session today that is running now.
     *
     * @param array<string, mixed> $overrides
     */
    private function todaySession(array $overrides = []): int
    {
        return $this->makeSession($overrides + ['test_date' => date('Y-m-d'), 'starts_at' => '00:00:00', 'ends_at' => '23:59:59']);
    }

    /**
     * @return array<string, mixed>
     */
    private function seat(int $registrationId): array
    {
        return db_connect()->table('test_assignments')->where('registration_id', $registrationId)->get()->getRowArray();
    }

    private function testStatus(int $registrationId): string
    {
        return (string) db_connect()->table('registrations')->where('id', $registrationId)->get()->getRowArray()['test_status'];
    }

    private function attendanceEvents(int $registrationId): int
    {
        return db_connect()->table('audit_logs')->where('event', 'test_attendance')->where('subject_type', 'registrations')->where('subject_id', (string) $registrationId)->countAllResults();
    }

    public function testRolesAndGuests(): void
    {
        $session = $this->todaySession();
        $routes  = [
            ['get', 'admin/tes/kehadiran'],
            ['post', 'admin/tes/kehadiran/cari'],
            ['get', 'admin/tes/kehadiran/sesi/' . $session],
            ['post', 'admin/tes/kehadiran/sesi/' . $session . '/pindai'],
            ['post', 'admin/tes/kehadiran/sesi/' . $session . '/catat'],
            ['post', 'admin/tes/kehadiran/sesi/' . $session . '/sisa'],
            ['post', 'admin/tes/kehadiran/sesi/' . $session . '/pindahkan'],
            ['get', 'admin/tes/sesi/' . $session . '/daftar-hadir'],
        ];
        $pimpinan = $this->staff('pimpinan');
        $viewer   = $this->viewer('tanpahadir', ['dasbor.view', 'pendaftar.view']);

        foreach ($routes as [$method, $url]) {
            $this->fresh();
            $this->{$method}($url)->assertRedirectTo(site_url('masuk'));
            $this->actingAs($pimpinan)->{$method}($url)->assertRedirectTo(site_url('admin/akses-ditolak'));
            $this->actingAs($viewer)->{$method}($url)->assertRedirectTo(site_url('admin/akses-ditolak'));
        }

        foreach (['admin', 'panitia', 'petugas_tes'] as $group) {
            $this->fresh();
            $user = $this->staff($group);
            $this->assertInertia($this->actingAs($user)->get('admin/tes/kehadiran'), 'Tes/Kehadiran');
            $this->assertInertia($this->actingAs($user)->get('admin/tes/kehadiran/sesi/' . $session), 'Tes/KehadiranSesi');
        }

        // A role-less account with only the attendance permission works too.
        $this->fresh();
        $this->assertInertia($this->actingAs($this->viewer('hadirsaja', ['dasbor.view', 'tes.kehadiran']))->get('admin/tes/kehadiran'), 'Tes/Kehadiran');
    }

    public function testListShowsTodayFirstThenUpcomingAndPast(): void
    {
        $wave      = $this->makeWave(['name' => 'Gelombang Khusus']);
        $today     = $this->todaySession(['label' => 'Sesi Pagi', 'wave_id' => $wave, 'quota' => 10]);
        $later     = $this->makeSession(['test_date' => date('Y-m-d', strtotime('+7 days')), 'label' => 'Minggu Depan']);
        $soon      = $this->makeSession(['test_date' => date('Y-m-d', strtotime('+1 day')), 'label' => 'Besok']);
        $old       = $this->makeSession(['test_date' => date('Y-m-d', strtotime('-7 days')), 'label' => 'Lama']);
        $yesterday = $this->makeSession(['test_date' => date('Y-m-d', strtotime('-1 day')), 'label' => 'Kemarin']);
        $this->makeSession(['academic_year' => '2026/2027', 'test_date' => date('Y-m-d'), 'label' => 'Tahun Lalu']);

        $statuses = ['present', 'finished', 'absent', 'pending', 'rescheduled'];

        foreach ($statuses as $status) {
            $this->makeAssignment((int) $this->makeApplicant()['id'], $today, ['status' => $status]);
        }

        $cancelled = $this->makeApplicant(['status' => 'cancelled']);
        $this->makeAssignment((int) $cancelled['id'], $today, ['status' => 'present']);

        $this->assertInertia($this->actingAs($this->staff('petugas_tes'))->get('admin/tes/kehadiran'), 'Tes/Kehadiran', function (array $props) use ($today, $later, $soon, $old, $yesterday): void {
            $this->assertSame('Kehadiran Tes', $props['title']);
            $this->assertSame(['Dasbor', 'Tes', 'Kehadiran Tes'], array_column($props['breadcrumbs'], 'label'));
            $this->assertSame(date('Y-m-d'), $props['today']['date']);
            $this->assertSame(site_url('admin/tes/kehadiran/cari'), $props['links']['find']);

            $this->assertSame([$today], array_column($props['sessions']['today'], 'id'));
            $card = $props['sessions']['today'][0];
            $this->assertSame('Sesi Pagi', $card['label']);
            $this->assertSame('Gelombang Khusus', $card['wave']);
            $this->assertSame('now', $card['state']);
            $this->assertSame(10, $card['quota']);
            $this->assertSame(['seated' => 5, 'present' => 1, 'absent' => 1, 'finished' => 1, 'pending' => 2], $card['counts']);
            $this->assertSame(site_url('admin/tes/kehadiran/sesi/' . $today), $card['url']);
            $this->assertStringContainsString('WIB', $card['time']);

            $this->assertSame([[$soon], [$later]], array_map(static fn (array $day): array => array_column($day['sessions'], 'id'), $props['sessions']['upcoming']));
            $this->assertSame('later', $props['sessions']['upcoming'][0]['sessions'][0]['state']);
            // Past days: the most recent first.
            $this->assertSame([[$yesterday], [$old]], array_map(static fn (array $day): array => array_column($day['sessions'], 'id'), $props['sessions']['past']));
            $this->assertSame('ended', $props['sessions']['past'][0]['sessions'][0]['state']);
            $this->assertSame('Belum datang', $props['t']['TesKehadiran']['countPending']);
        });
    }

    public function testListWithoutSessions(): void
    {
        $this->assertInertia($this->actingAs($this->staff('panitia'))->get('admin/tes/kehadiran'), 'Tes/Kehadiran', function (array $props): void {
            $this->assertSame(['today' => [], 'upcoming' => [], 'past' => []], $props['sessions']);
        });
    }

    public function testSessionPageHasFactsCountsAndTheRosterInSeatOrder(): void
    {
        $session = $this->todaySession(['label' => 'Sesi 1', 'quota' => 3]);
        $budi    = $this->makeApplicant(['full_name' => 'Budi Santoso', 'gender' => 'L']);
        $citra   = $this->makeApplicant(['full_name' => 'Citra Lestari']);
        $dewi    = $this->makeApplicant(['full_name' => 'Dewi Anggraini']);
        $gone    = $this->makeApplicant(['full_name' => 'Eko Batal', 'status' => 'cancelled']);
        $this->makeAssignment((int) $budi['id'], $session, ['seat_number' => 2]);
        $this->makeAssignment((int) $citra['id'], $session, ['seat_number' => 1, 'status' => 'present', 'attended_at' => date('Y-m-d') . ' 07:42:10']);
        $this->makeAssignment((int) $dewi['id'], $session, ['seat_number' => null, 'status' => 'finished']);
        $this->makeAssignment((int) $gone['id'], $session, ['seat_number' => 3]);

        $this->assertInertia($this->actingAs($this->staff('panitia'))->get('admin/tes/kehadiran/sesi/' . $session), 'Tes/KehadiranSesi', function (array $props) use ($session, $budi, $citra, $dewi): void {
            $this->assertSame('Kehadiran Sesi 1', $props['title']);
            $this->assertSame(['Dasbor', 'Tes', 'Kehadiran Tes', 'Sesi 1'], array_column($props['breadcrumbs'], 'label'));
            $this->assertSame(site_url('admin/tes/kehadiran'), $props['breadcrumbs'][2]['url']);
            $this->assertStringContainsString('Ruang', $props['description']);
            $this->assertSame('23.59', $props['session']['endsAt']);
            $this->assertTrue($props['session']['full']);
            $this->assertSame(['seated' => 3, 'present' => 1, 'absent' => 0, 'finished' => 1, 'pending' => 1], $props['counts']);
            $this->assertSame([(int) $citra['id'], (int) $budi['id'], (int) $dewi['id']], array_column($props['roster'], 'id'));
            $this->assertSame(['id' => (int) $citra['id'], 'seat' => 1, 'number' => $citra['registration_number'], 'name' => 'Citra Lestari', 'className' => 'Kelas Reguler', 'status' => 'present', 'attendedAt' => '07.42'], $props['roster'][0]);
            $this->assertNull($props['roster'][2]['seat']);
            $this->assertNull($props['scan']);
            $this->assertSame([
                'scan'      => site_url('admin/tes/kehadiran/sesi/' . $session . '/pindai'),
                'record'    => site_url('admin/tes/kehadiran/sesi/' . $session . '/catat'),
                'remaining' => site_url('admin/tes/kehadiran/sesi/' . $session . '/sisa'),
                'move'      => site_url('admin/tes/kehadiran/sesi/' . $session . '/pindahkan'),
                'sheet'     => site_url('admin/tes/sesi/' . $session . '/daftar-hadir'),
                'back'      => site_url('admin/tes/kehadiran'),
            ], $props['links']);
        });

        $this->actingAs($this->staff('panitia'))->get('admin/tes/kehadiran/sesi/999999')->assertStatus(404);
    }

    public function testScanShowsTheParticipantWithoutRecording(): void
    {
        $session   = $this->todaySession();
        $applicant = $this->makeApplicant(['full_name' => 'Budi Santoso']);
        $id        = (int) $applicant['id'];
        $this->makeAssignment($id, $session, ['seat_number' => 4]);
        $panitia = $this->staff('panitia');
        $url     = 'admin/tes/kehadiran/sesi/' . $session . '/pindai';

        $result = $this->actingAs($panitia)->post($url, ['kode' => strtolower((string) $applicant['registration_number'])]);
        $result->assertRedirectTo(site_url('admin/tes/kehadiran/sesi/' . $session));
        $result->assertSessionHas('pindai', $id);
        $this->assertSame('pending', $this->seat($id)['status']);

        // A card URL works the same.
        $token = (new CardTokenService())->tokenFor($id);
        $this->actingAs($panitia)->post($url, ['kode' => site_url('kartu/' . $token)])->assertSessionHas('pindai', $id);

        // The page shows them in the scan panel.
        $this->assertInertia($this->actingAs($panitia)->get('admin/tes/kehadiran/sesi/' . $session . '?peserta=' . $id), 'Tes/KehadiranSesi', function (array $props) use ($id, $applicant): void {
            $this->assertSame('here', $props['scan']['state']);
            $this->assertSame(['id' => $id, 'number' => $applicant['registration_number'], 'name' => 'Budi Santoso', 'gender' => 'P', 'className' => 'Kelas Reguler', 'seat' => 4, 'status' => 'pending', 'attendedAt' => null, 'photo' => null], $props['scan']['applicant']);
            $this->assertNull($props['scan']['other']);
        });
    }

    public function testCardCheckPageOffersCatatHadirToAttendanceStaff(): void
    {
        $session   = $this->todaySession();
        $applicant = $this->makeApplicant(['full_name' => 'Budi Santoso']);
        $id        = (int) $applicant['id'];
        $this->makeAssignment($id, $session, ['seat_number' => 4]);
        $url = 'kartu/' . (new CardTokenService())->tokenFor($id);

        // Guests and staff without tes.kehadiran get no attendance block.
        $this->assertInertia($this->get($url), 'Kartu/Periksa', fn (array $props) => $this->assertNull($props['attendance']));
        $this->assertInertia($this->actingAs($this->staff('pimpinan'))->get($url), 'Kartu/Periksa', fn (array $props) => $this->assertNull($props['attendance']));

        $this->fresh();
        $officer = $this->staff('petugas_tes');
        $this->assertInertia($this->actingAs($officer)->get($url), 'Kartu/Periksa', function (array $props) use ($id, $session): void {
            $this->assertSame('pending', $props['attendance']['status']);
            $this->assertSame(site_url('admin/tes/kehadiran/sesi/' . $session . '/catat'), $props['attendance']['recordUrl']);
            $this->assertSame(site_url('admin/tes/kehadiran/sesi/' . $session) . '?peserta=' . $id, $props['attendance']['rosterUrl']);
            $this->assertSame($id, $props['attendance']['registrationId']);
            $this->assertNotNull($props['attendance']['session']);
        });

        // The button posts to the roster's record action and lands on the session with the participant shown.
        $this->actingAs($officer)->post('admin/tes/kehadiran/sesi/' . $session . '/catat', ['registration_id' => $id, 'status' => 'present', 'pindai' => '1'])
            ->assertRedirectTo(site_url('admin/tes/kehadiran/sesi/' . $session));
        $this->assertSame('present', $this->seat($id)['status']);
        $this->assertInertia($this->actingAs($officer)->get($url), 'Kartu/Periksa', fn (array $props) => $this->assertSame('present', $props['attendance']['status']));

        // Without a seat: the block says so and offers nothing to record.
        $other = $this->makeApplicant();
        $this->assertInertia($this->actingAs($officer)->get('kartu/' . (new CardTokenService())->tokenFor((int) $other['id'])), 'Kartu/Periksa', function (array $props): void {
            $this->assertNull($props['attendance']['session']);
            $this->assertNull($props['attendance']['recordUrl']);
        });
    }

    public function testScanRefusalsAreFriendly(): void
    {
        $session = $this->todaySession();
        $panitia = $this->staff('panitia');
        $url     = 'admin/tes/kehadiran/sesi/' . $session . '/pindai';

        $this->actingAs($panitia)->post($url, ['kode' => '  '])->assertSessionHas('error', lang('TesKehadiran.codeRequired'));
        $this->actingAs($panitia)->post($url, ['kode' => 'PMB-2027-9999'])->assertSessionHas('error', lang('TesKehadiran.scanNotFound', ['PMB-2027-9999']));

        $gone = $this->makeApplicant(['status' => 'cancelled', 'full_name' => 'Eko Batal']);
        $this->actingAs($panitia)->post($url, ['kode' => $gone['registration_number']])->assertSessionHas('error', lang('TesKehadiran.scanCancelled', ['Eko Batal']));

        $applicant = $this->makeApplicant();
        $cards     = new CardTokenService();
        $old       = $cards->tokenFor((int) $applicant['id']);
        $cards->renew((int) $applicant['id'], (int) $panitia->id);
        $this->actingAs($panitia)->post($url, ['kode' => site_url('kartu/' . $old)])->assertSessionHas('error', lang('TesKehadiran.scanRevoked'));

        $this->actingAs($panitia)->post('admin/tes/kehadiran/sesi/999999/pindai', ['kode' => 'x'])->assertStatus(404);
    }

    public function testScanPanelWarnsAboutAnotherSessionOrNoSeat(): void
    {
        $here      = $this->todaySession(['label' => 'Sesi Sini']);
        $there     = $this->todaySession(['label' => 'Sesi Sana', 'starts_at' => '10:00:00']);
        $elsewhere = $this->makeApplicant(['full_name' => 'Citra Lestari']);
        $free      = $this->makeApplicant(['full_name' => 'Dewi Anggraini']);
        $this->makeAssignment((int) $elsewhere['id'], $there);
        $panitia = $this->staff('panitia');

        $this->assertInertia($this->actingAs($panitia)->get('admin/tes/kehadiran/sesi/' . $here . '?peserta=' . $elsewhere['id']), 'Tes/KehadiranSesi', function (array $props) use ($there, $elsewhere): void {
            $this->assertSame('elsewhere', $props['scan']['state']);
            $this->assertSame('Citra Lestari dijadwalkan di sesi lain.', $props['scan']['message']);
            $this->assertStringStartsWith('Jadwalnya: ', $props['scan']['other']['label']);
            $this->assertSame(site_url('admin/tes/kehadiran/sesi/' . $there) . '?peserta=' . $elsewhere['id'], $props['scan']['other']['url']);
            $this->assertNull($props['scan']['applicant']['status']);
        });

        $this->assertInertia($this->actingAs($panitia)->get('admin/tes/kehadiran/sesi/' . $here . '?peserta=' . $free['id']), 'Tes/KehadiranSesi', function (array $props): void {
            $this->assertSame('unscheduled', $props['scan']['state']);
            $this->assertSame('Dewi Anggraini belum punya jadwal tes.', $props['scan']['message']);
        });

        $this->assertInertia($this->actingAs($panitia)->get('admin/tes/kehadiran/sesi/' . $here . '?peserta=999999'), 'Tes/KehadiranSesi', function (array $props): void {
            $this->assertNull($props['scan']);
        });
    }

    public function testEachRecordIsAuditedAndTestStatusFollows(): void
    {
        $session   = $this->todaySession();
        $applicant = $this->makeApplicant(['full_name' => 'Budi Santoso']);
        $id        = (int) $applicant['id'];
        $this->makeAssignment($id, $session);
        $staff = $this->staff('petugas_tes');
        $url   = 'admin/tes/kehadiran/sesi/' . $session . '/catat';

        $steps = [
            ['present', 'present', 'Budi Santoso tercatat hadir.'],
            ['finished', 'finished', 'Budi Santoso tercatat selesai tes.'],
            ['absent', 'absent', 'Budi Santoso tercatat tidak hadir.'],
            ['pending', 'scheduled', 'Catatan kehadiran Budi Santoso dibatalkan. Statusnya kembali "Belum tes".'],
        ];

        foreach ($steps as $i => [$status, $area, $message]) {
            $result = $this->actingAs($staff)->post($url, ['registration_id' => $id, 'status' => $status]);
            $result->assertRedirectTo(site_url('admin/tes/kehadiran/sesi/' . $session));
            $result->assertSessionHas('message', $message);
            $this->assertSame($status, $this->seat($id)['status']);
            $this->assertSame($area, $this->testStatus($id));
            $this->assertSame($i + 1, $this->attendanceEvents($id));
        }

        // "Selesai" keeps the arrival time; the undo clears it.
        $this->actingAs($staff)->post($url, ['registration_id' => $id, 'status' => 'present']);
        $arrived = $this->seat($id)['attended_at'];
        $this->actingAs($staff)->post($url, ['registration_id' => $id, 'status' => 'finished']);
        $this->assertSame($arrived, $this->seat($id)['attended_at']);
        $this->assertSame((int) $staff->id, (int) $this->seat($id)['recorded_by']);

        // The same status again changes and logs nothing.
        $events = $this->attendanceEvents($id);
        $this->actingAs($staff)->post($url, ['registration_id' => $id, 'status' => 'finished'])->assertSessionHas('message', 'Status Budi Santoso tidak berubah.');
        $this->assertSame($events, $this->attendanceEvents($id));

        // From the scan panel the participant stays shown.
        $this->actingAs($staff)->post($url, ['registration_id' => $id, 'status' => 'pending', 'pindai' => '1'])->assertSessionHas('pindai', $id);

        $event = db_connect()->table('audit_logs')->where('event', 'test_attendance')->orderBy('id', 'DESC')->get(1)->getRowArray();
        $this->assertSame(['status' => 'pending', 'session_id' => $session], json_decode((string) $event['new_values'], true));
        $this->assertSame((string) $staff->id, (string) $event['user_id']);
    }

    public function testRecordRefusals(): void
    {
        $here  = $this->todaySession();
        $there = $this->todaySession(['starts_at' => '10:00:00']);
        $other = $this->makeApplicant();
        $this->makeAssignment((int) $other['id'], $there);
        $cancelled = $this->makeApplicant(['status' => 'cancelled']);
        $this->makeAssignment((int) $cancelled['id'], $here);
        $deleted = $this->makeApplicant();
        $this->makeAssignment((int) $deleted['id'], $here);
        model(RegistrationModel::class, false)->delete((int) $deleted['id']);
        $free  = $this->makeApplicant();
        $staff = $this->staff('panitia');
        $url   = 'admin/tes/kehadiran/sesi/' . $here . '/catat';

        foreach ([
            [(int) $other['id'], 'present', 'TesKehadiran.otherSession'],
            [(int) $cancelled['id'], 'present', 'TesKehadiran.cancelled'],
            [(int) $deleted['id'], 'present', 'TesKehadiran.deleted'],
            [(int) $free['id'], 'present', 'TesKehadiran.notScheduled'],
            [999999, 'present', 'TesKehadiran.notApplicant'],
            [(int) $other['id'], 'rescheduled', 'TesKehadiran.badStatus'],
        ] as [$id, $status, $key]) {
            $this->actingAs($staff)->post($url, ['registration_id' => $id, 'status' => $status])->assertSessionHas('error', lang($key));
        }

        $this->assertSame('pending', $this->seat((int) $other['id'])['status']);
        $this->assertSame('pending', $this->seat((int) $cancelled['id'])['status']);
        $this->assertSame(0, db_connect()->table('audit_logs')->where('event', 'test_attendance')->countAllResults());
    }

    public function testMarkTheRestAbsentAfterTheSession(): void
    {
        $running = $this->todaySession();
        $ended   = $this->makeSession(['test_date' => date('Y-m-d', strtotime('-1 day'))]);
        $ids     = [];

        foreach (['pending', 'rescheduled', 'present'] as $status) {
            $ids[] = $id = (int) $this->makeApplicant()['id'];
            $this->makeAssignment($id, $ended, ['status' => $status]);
        }

        $staff = $this->staff('panitia');
        $this->actingAs($staff)->post('admin/tes/kehadiran/sesi/' . $running . '/sisa')->assertSessionHas('error', lang('TesKehadiran.notEnded'));

        $result = $this->actingAs($staff)->post('admin/tes/kehadiran/sesi/' . $ended . '/sisa');
        $result->assertRedirectTo(site_url('admin/tes/kehadiran/sesi/' . $ended));
        $result->assertSessionHas('message', '2 peserta ditandai tidak hadir.');
        $this->assertSame(['absent', 'absent', 'present'], array_map(fn (int $id): string => $this->seat($id)['status'], $ids));
        $this->assertSame('absent', $this->testStatus($ids[0]));
        $this->assertSame(1, $this->attendanceEvents($ids[1]));

        $this->actingAs($staff)->post('admin/tes/kehadiran/sesi/' . $ended . '/sisa')->assertSessionHas('message', lang('TesKehadiran.allAbsentNone'));
    }

    public function testWalkInsAreMovedHereAndMarkedPresent(): void
    {
        $here      = $this->todaySession(['quota' => 1]);
        $there     = $this->todaySession(['starts_at' => '10:00:00']);
        $seated    = $this->makeApplicant(['full_name' => 'Budi Santoso']);
        $elsewhere = $this->makeApplicant(['full_name' => 'Citra Lestari']);
        $free      = $this->makeApplicant(['full_name' => 'Dewi Anggraini']);
        $this->makeAssignment((int) $seated['id'], $here, ['seat_number' => 1]);
        $this->makeAssignment((int) $elsewhere['id'], $there, ['seat_number' => 1]);
        $staff = $this->staff('panitia');
        $url   = 'admin/tes/kehadiran/sesi/' . $here . '/pindahkan';

        // The session is full: refused until staff confirm.
        $this->actingAs($staff)->post($url, ['registration_id' => $elsewhere['id']])->assertSessionHas('error');
        $this->assertSame($there, (int) $this->seat((int) $elsewhere['id'])['session_id']);

        $result = $this->actingAs($staff)->post($url, ['registration_id' => $elsewhere['id'], 'lebih_kuota' => '1']);
        $result->assertSessionHas('message', 'Citra Lestari dipindahkan ke sesi ini dan tercatat hadir.');
        $result->assertSessionHas('pindai', (int) $elsewhere['id']);
        $seat = $this->seat((int) $elsewhere['id']);
        $this->assertSame($here, (int) $seat['session_id']);
        $this->assertSame('present', $seat['status']);
        $this->assertSame('present', $this->testStatus((int) $elsewhere['id']));

        $change = db_connect()->table('test_schedule_changes')->where('registration_id', $elsewhere['id'])->get()->getRowArray();
        $this->assertSame('Hadir di sesi lain', $change['reason']);
        $this->assertSame($there, (int) $change['from_session_id']);
        $this->assertSame(1, db_connect()->table('audit_logs')->where('event', 'test_moved')->where('subject_id', (string) $elsewhere['id'])->countAllResults());
        $this->assertSame(1, $this->attendanceEvents((int) $elsewhere['id']));

        // Without a seat: assigned here, then present.
        $this->actingAs($staff)->post($url, ['registration_id' => $free['id'], 'lebih_kuota' => '1'])->assertSessionHas('message');
        $this->assertSame($here, (int) $this->seat((int) $free['id'])['session_id']);
        $this->assertSame('present', $this->seat((int) $free['id'])['status']);

        // Already seated here: just marked present.
        $this->actingAs($staff)->post($url, ['registration_id' => $seated['id']])->assertSessionHas('message');
        $this->assertSame('present', $this->seat((int) $seated['id'])['status']);

        $gone = $this->makeApplicant(['status' => 'cancelled']);
        $this->actingAs($staff)->post($url, ['registration_id' => $gone['id'], 'lebih_kuota' => '1'])->assertSessionHas('error', lang('TesKehadiran.cancelled'));
        $this->actingAs($staff)->post($url, ['registration_id' => 999999])->assertSessionHas('error', lang('TesKehadiran.notApplicant'));
    }

    public function testFindAParticipant(): void
    {
        $today     = $this->todaySession();
        $later     = $this->makeSession(['test_date' => date('Y-m-d', strtotime('+3 days'))]);
        $budi      = $this->makeApplicant(['full_name' => 'Budi Santoso']);
        $budiUtomo = $this->makeApplicant(['full_name' => 'Budi Utomo']);
        $citra     = $this->makeApplicant(['full_name' => 'Citra Lestari']);
        $free      = $this->makeApplicant(['full_name' => 'Dewi Tanpa Jadwal']);
        $gone      = $this->makeApplicant(['full_name' => 'Eko Batal', 'status' => 'cancelled']);
        $this->makeAssignment((int) $budi['id'], $later);
        $this->makeAssignment((int) $budiUtomo['id'], $today);
        $this->makeAssignment((int) $citra['id'], $later);
        $this->makeAssignment((int) $gone['id'], $today);
        $staff = $this->staff('petugas_tes');
        $url   = 'admin/tes/kehadiran/cari';

        // By number (any letter case) or card: straight to the session.
        $result = $this->actingAs($staff)->post($url, ['q' => strtolower((string) $citra['registration_number'])]);
        $result->assertRedirectTo(site_url('admin/tes/kehadiran/sesi/' . $later));
        $result->assertSessionHas('pindai', (int) $citra['id']);

        $token = (new CardTokenService())->tokenFor((int) $citra['id']);
        $this->actingAs($staff)->post($url, ['q' => site_url('kartu/' . $token)])->assertRedirectTo(site_url('admin/tes/kehadiran/sesi/' . $later));

        // One name match: straight there.
        $this->actingAs($staff)->post($url, ['q' => 'lestari'])->assertRedirectTo(site_url('admin/tes/kehadiran/sesi/' . $later));

        // Several: a list, today's session first.
        $result = $this->actingAs($staff)->post($url, ['q' => 'budi']);
        $result->assertRedirectTo(site_url('admin/tes/kehadiran'));
        $found = $_SESSION['found'];
        $this->assertSame(['Budi Utomo', 'Budi Santoso'], array_column($found, 'name'));
        $this->assertSame(site_url('admin/tes/kehadiran/sesi/' . $today) . '?peserta=' . $budiUtomo['id'], $found[0]['url']);

        // Refusals as field errors.
        $this->actingAs($staff)->post($url, ['q' => ' '])->assertSessionHas('errors', ['q' => lang('TesKehadiran.findRequired')]);
        $this->actingAs($staff)->post($url, ['q' => 'bu'])->assertSessionHas('errors', ['q' => lang('TesKehadiran.findShort')]);
        $this->actingAs($staff)->post($url, ['q' => 'Zaenal'])->assertSessionHas('errors', ['q' => lang('TesKehadiran.findNone', ['Zaenal'])]);
        $this->actingAs($staff)->post($url, ['q' => 'batal'])->assertSessionHas('errors', ['q' => lang('TesKehadiran.findNone', ['batal'])]);
        $this->actingAs($staff)->post($url, ['q' => $free['registration_number']])->assertSessionHas('errors', ['q' => lang('TesKehadiran.scanUnscheduled', ['Dewi Tanpa Jadwal'])]);
        $this->actingAs($staff)->post($url, ['q' => $gone['registration_number']])->assertSessionHas('errors', ['q' => lang('TesKehadiran.scanCancelled', ['Eko Batal'])]);
    }

    public function testDashboardSessionsLinkToTheRoster(): void
    {
        $session = $this->todaySession();

        $this->assertInertia($this->actingAs($this->staff('petugas_tes'))->get('admin'), 'App/Dashboard', function (array $props) use ($session): void {
            $this->assertSame(site_url('admin/tes/kehadiran/sesi/' . $session), $props['sessions']['items'][0]['url']);
        });
    }
}
