<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;
use Modules\Kartu\Services\CardTokenService;
use Modules\Pendaftaran\Models\RegistrationModel;
use Modules\Tes\Libraries\AttendanceSheetPdf;
use Modules\Tes\Models\TestSessionModel;
use Modules\Tes\Services\Attendance;
use Tests\Support\Database\FastDatabase;
use Tests\Support\Tes\TesFixtures;

/**
 * Attendance service (FR-TEST-03, D-061): resolving cards and numbers,
 * recording Hadir / Tidak hadir / undo with one audit event each, and
 * marking the rest of an ended session absent.
 *
 * @internal
 */
final class TesKehadiranServiceTest extends CIUnitTestCase
{
    use FastDatabase;
    use TesFixtures;

    protected $namespace;
    protected $refresh = true;

    private function staffId(): int
    {
        return (int) $this->makeStaff('panitia')->id;
    }

    private function assignment(int $applicantId): array
    {
        return db_connect()->table('test_assignments')->where('registration_id', $applicantId)->get()->getRowArray();
    }

    public function testResolvesNumbersInAnyCase(): void
    {
        $applicant = $this->makeApplicant();
        $session   = $this->makeSession();
        $this->makeAssignment((int) $applicant['id'], $session);

        $found = (new Attendance())->resolve('  pmb-2027-0001 ');

        $this->assertSame((int) $applicant['id'], (int) $found['applicant']['id']);
        $this->assertSame($session, $found['schedule']['session_id']);
        $this->assertNull((new Attendance())->resolve('PMB-2027-9999'));
        $this->assertNull((new Attendance())->resolve(''));
    }

    public function testResolvesCardUrlsAndCodes(): void
    {
        $applicant = $this->makeApplicant();
        $token     = (new CardTokenService())->tokenFor((int) $applicant['id']);
        $service   = new Attendance();

        $this->assertSame((int) $applicant['id'], (int) $service->resolve(site_url('kartu/' . $token))['applicant']['id']);
        $this->assertSame((int) $applicant['id'], (int) $service->resolve($token)['applicant']['id']);
        $this->assertNull($service->resolve($token)['schedule']);
        $this->assertNull($service->resolve('https://contoh.test/kartu/' . str_repeat('x', 43)));
    }

    public function testRevokedCardIsRefusedWithAClearMessage(): void
    {
        $applicant = $this->makeApplicant();
        $cards     = new CardTokenService();
        $old       = $cards->tokenFor((int) $applicant['id']);
        $cards->renew((int) $applicant['id'], $this->staffId());

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('sudah tidak berlaku');
        (new Attendance())->resolve(site_url('kartu/' . $old));
    }

    public function testRecordsPresentAbsentAndUndo(): void
    {
        $applicant = $this->makeApplicant();
        $id        = (int) $applicant['id'];
        $session   = $this->makeSession();
        $this->makeAssignment($id, $session);
        $staff   = $this->staffId();
        $service = new Attendance();

        $result = $service->record($id, 'present', $staff);
        $this->assertTrue($result['changed']);
        $this->assertSame('pending', $result['previous']);
        $row = $this->assignment($id);
        $this->assertSame('present', $row['status']);
        $this->assertNotNull($row['attended_at']);
        $this->assertSame($staff, (int) $row['recorded_by']);

        // The same status again changes nothing and logs nothing.
        $this->assertFalse($service->record($id, 'present', $staff)['changed']);

        $service->record($id, 'absent', $staff);
        $row = $this->assignment($id);
        $this->assertSame('absent', $row['status']);
        $this->assertNull($row['attended_at']);

        $service->record($id, 'pending', $staff);
        $row = $this->assignment($id);
        $this->assertSame('pending', $row['status']);
        $this->assertNull($row['recorded_by']);

        $events = db_connect()->table('audit_logs')->where('event', 'test_attendance')->where('subject_id', (string) $id)->orderBy('id')->get()->getResultArray();
        $this->assertCount(3, $events);
        $this->assertSame(['status' => 'pending'], json_decode((string) $events[0]['old_values'], true));
        $this->assertStringContainsString('Belum tes → Hadir', $events[0]['description']);
        $this->assertSame(0, db_connect()->table('audit_logs')->where('subject_type', 'test_assignments')->where('event <>', 'created')->countAllResults());
    }

    public function testRecordRefusals(): void
    {
        $service = new Attendance();
        $staff   = $this->staffId();
        $free    = $this->makeApplicant();
        $gone    = $this->makeApplicant(['status' => 'cancelled']);
        $this->makeAssignment((int) $gone['id'], $this->makeSession());

        foreach ([
            [(int) $free['id'], 'present', 'belum punya jadwal'],
            [(int) $gone['id'], 'present', 'sudah dibatalkan'],
            [999, 'present', 'tidak ditemukan'],
            [(int) $free['id'], 'rescheduled', 'belum sesuai'],
        ] as [$id, $status, $message]) {
            try {
                $service->record($id, $status, $staff);
                $this->fail('Expected a refusal for ' . $status);
            } catch (DomainException $e) {
                $this->assertStringContainsString($message, $e->getMessage());
            }
        }
    }

    public function testRecordsFinishedKeepingTheArrivalTime(): void
    {
        $applicant = $this->makeApplicant();
        $id        = (int) $applicant['id'];
        $this->makeAssignment($id, $this->makeSession());
        $staff   = $this->staffId();
        $service = new Attendance();

        // Straight to "Selesai" (no arrival recorded): the time of the record.
        $service->record($id, 'finished', $staff);
        $this->assertNotNull($this->assignment($id)['attended_at']);
        $this->assertSame('finished', db_connect()->table('registrations')->where('id', $id)->get()->getRowArray()['test_status']);

        $service->record($id, 'present', $staff);
        db_connect()->table('test_assignments')->where('registration_id', $id)->update(['attended_at' => '2027-06-12 07:40:00']);
        $service->record($id, 'finished', $staff);
        $this->assertSame('2027-06-12 07:40:00', $this->assignment($id)['attended_at']);
    }

    public function testRecordInASessionRefusesParticipantsOfOtherSessionsAndDeletedRegistrations(): void
    {
        $service = new Attendance();
        $staff   = $this->staffId();
        $here    = $this->makeSession();
        $there   = $this->makeSession(['starts_at' => '10:00:00', 'ends_at' => '12:00:00']);
        $other   = $this->makeApplicant();
        $this->makeAssignment((int) $other['id'], $there);
        $deleted = $this->makeApplicant();
        $this->makeAssignment((int) $deleted['id'], $here);
        model(RegistrationModel::class, false)->delete((int) $deleted['id']);

        foreach ([[(int) $other['id'], 'sesi lain'], [(int) $deleted['id'], 'sudah dihapus']] as [$id, $message]) {
            try {
                $service->record($id, 'present', $staff, $here);
                $this->fail('Expected a refusal');
            } catch (DomainException $e) {
                $this->assertStringContainsString($message, $e->getMessage());
            }
        }

        $this->assertSame('pending', $this->assignment((int) $other['id'])['status']);
        $this->assertTrue($service->record((int) $other['id'], 'present', $staff, $there)['changed']);
    }

    public function testRosterCountsAndNameSearch(): void
    {
        $today  = $this->makeSession(['test_date' => date('Y-m-d')]);
        $later  = $this->makeSession(['test_date' => date('Y-m-d', strtotime('+2 days'))]);
        $old    = $this->makeSession(['academic_year' => '2026/2027', 'test_date' => date('Y-m-d')]);
        $budi   = $this->makeApplicant(['full_name' => 'Budi Santoso']);
        $budi2  = $this->makeApplicant(['full_name' => 'Budi Utomo']);
        $citra  = $this->makeApplicant(['full_name' => 'Citra 100%']);
        $gone   = $this->makeApplicant(['full_name' => 'Budi Batal', 'status' => 'cancelled']);
        $lastYr = $this->makeApplicant(['full_name' => 'Budi Lama']);
        $this->makeAssignment((int) $budi['id'], $later, ['seat_number' => 1, 'status' => 'present']);
        $this->makeAssignment((int) $budi2['id'], $today, ['seat_number' => 2, 'status' => 'rescheduled']);
        $this->makeAssignment((int) $citra['id'], $today, ['seat_number' => 1, 'status' => 'finished']);
        $this->makeAssignment((int) $gone['id'], $today, ['seat_number' => 3]);
        $this->makeAssignment((int) $lastYr['id'], $old);
        $service = new Attendance();

        $roster = $service->roster($today);
        $this->assertSame(['Citra 100%', 'Budi Utomo'], array_column($roster, 'full_name'));
        $this->assertSame('Kelas Reguler', $roster[0]['class_name']);
        $this->assertSame(['seated' => 2, 'present' => 0, 'absent' => 0, 'finished' => 1, 'pending' => 1], Attendance::counts($roster));

        $found = $service->findByName('BUDI', $this->currentYearId());
        $this->assertSame(['Budi Utomo', 'Budi Santoso'], array_column($found, 'full_name'));
        $this->assertSame($today, (int) $found[0]['session_id']);
        $this->assertSame(['Citra 100%'], array_column($service->findByName('100%', $this->currentYearId()), 'full_name'));
        $this->assertSame([], $service->findByName('10_%', $this->currentYearId()));
    }

    public function testMarkRemainingAbsentAfterTheSession(): void
    {
        $session = $this->makeSession(['test_date' => date('Y-m-d', strtotime('-1 day'))]);
        $ids     = [];

        foreach (['pending', 'rescheduled', 'present', 'absent'] as $status) {
            $applicant = $this->makeApplicant();
            $ids[]     = (int) $applicant['id'];
            $this->makeAssignment((int) $applicant['id'], $session, ['status' => $status]);
        }

        $cancelled = $this->makeApplicant(['status' => 'cancelled']);
        $this->makeAssignment((int) $cancelled['id'], $session);

        $staff = $this->staffId();
        $this->assertSame(2, (new Attendance())->markRemainingAbsent($session, $staff));
        $this->assertSame(['absent', 'absent', 'present', 'absent'], array_map(fn (int $id): string => $this->assignment($id)['status'], $ids));
        $this->assertSame('pending', $this->assignment((int) $cancelled['id'])['status']);
        $this->assertSame(2, db_connect()->table('audit_logs')->where('event', 'test_attendance')->countAllResults());
        $this->assertSame(0, (new Attendance())->markRemainingAbsent($session, $staff));
    }

    public function testMarkRemainingAbsentWaitsForTheEnd(): void
    {
        $session = $this->makeSession(['test_date' => date('Y-m-d', strtotime('+1 day'))]);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('belum selesai');
        (new Attendance())->markRemainingAbsent($session, $this->staffId());
    }

    public function testSessionTimeHelpers(): void
    {
        $past   = ['test_date' => date('Y-m-d', strtotime('-1 day')), 'starts_at' => '07:30:00', 'ends_at' => '09:30:00'];
        $future = ['test_date' => date('Y-m-d', strtotime('+1 day')), 'starts_at' => '07:30:00', 'ends_at' => '09:30:00'];
        $now    = ['test_date' => date('Y-m-d'), 'starts_at' => '00:00:00', 'ends_at' => '23:59:59'];

        $this->assertTrue(Attendance::hasEnded($past));
        $this->assertFalse(Attendance::hasEnded($future));
        $this->assertFalse(Attendance::isRunning($future));
        $this->assertTrue(Attendance::isRunning($now));
    }

    public function testAttendanceSheetHasEveryParticipant(): void
    {
        $session = $this->makeSession(['label' => 'Sesi Pagi']);

        for ($i = 0; $i < 30; $i++) {
            $applicant = $this->makeApplicant(['gender' => $i % 3 === 0 ? 'L' : 'P', 'full_name' => 'Peserta Dengan Nama Yang Sangat Panjang Sekali Nomor ' . $i]);
            $this->makeAssignment((int) $applicant['id'], $session, ['seat_number' => $i + 1, 'status' => $i === 0 ? 'present' : 'pending']);
        }

        $pdf = (new AttendanceSheetPdf())->render(
            model(TestSessionModel::class)->findWithStats($session),
            (new Attendance())->roster($session),
        );

        $this->assertStringStartsWith('%PDF', $pdf);
        // 30 rows do not fit on one page: two pages.
        $this->assertSame(2, preg_match_all('#/Type /Page\b#', $pdf));

        $empty = (new AttendanceSheetPdf())->render(model(TestSessionModel::class)->findWithStats($this->makeSession()), []);
        $this->assertStringStartsWith('%PDF', $empty);
    }
}
