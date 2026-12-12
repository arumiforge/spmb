<?php

declare(strict_types=1);

namespace Modules\Tes\Services;

use CodeIgniter\Database\BaseConnection;
use DomainException;
use Modules\Kartu\Services\CardTokenService;
use Modules\Pendaftaran\Models\RegistrationModel;
use Modules\Pendaftaran\Services\RegistrationStatus;
use Modules\Tes\Libraries\TestSchedule;
use Modules\Tes\Models\TestAssignmentModel;
use Modules\Tes\Models\TestSessionModel;

/**
 * Test attendance (FR-TEST-03, D-061): finds an applicant from a scanned card
 * or a typed registration number, and records Hadir / Tidak hadir / undo.
 *
 * The only writer of test_assignments.status besides Scheduler (package B).
 * Writes skip the model's generic audit callbacks and log one meaningful
 * event per registration instead (test_attendance, old → new status, D-042), and
 * registrations.test_status follows (D-127; "finished" from D-123).
 * Refusals throw DomainException with a friendly Indonesian message.
 */
class Attendance
{
    /**
     * Statuses staff may record; "pending" is the undo (back to "Belum tes").
     *
     * @var list<string>
     */
    public const RECORDABLE = [TestAssignmentModel::PRESENT, TestAssignmentModel::ABSENT, TestAssignmentModel::FINISHED, TestAssignmentModel::PENDING];

    /**
     * Seat status → registrations.test_status.
     */
    public const AREA = [
        TestAssignmentModel::PENDING     => 'scheduled',
        TestAssignmentModel::RESCHEDULED => 'scheduled',
        TestAssignmentModel::PRESENT     => 'present',
        TestAssignmentModel::ABSENT      => 'absent',
        TestAssignmentModel::FINISHED    => 'finished',
    ];

    private readonly TestAssignmentModel $assignments;
    private readonly BaseConnection $db;

    public function __construct(?TestAssignmentModel $assignments = null)
    {
        $this->assignments = $assignments ?? model(TestAssignmentModel::class);
        $this->db          = db_connect();
    }

    /**
     * The applicant behind a card URL (…/kartu/<token>), a bare card code or a
     * registration number (exact, any letter case), with their current
     * schedule (TestSchedule::forRegistration, null when not scheduled).
     * Returns null when nothing matches; throws for a revoked card.
     *
     * @return array{applicant: array<string, mixed>, schedule: array<string, mixed>|null}|null
     *
     * @throws DomainException revoked card
     */
    public function resolve(string $input): ?array
    {
        $input = trim($input);

        if ($input === '' || mb_strlen($input) > 300) {
            return null;
        }

        $isUrl = preg_match('#/kartu/([A-Za-z0-9_-]+)/?(?:[?\#].*)?$#', $input, $m) === 1;
        $code  = $isUrl ? $m[1] : $input;
        $cards = new CardTokenService();

        $applicant = null;

        if (preg_match('/\A[A-Za-z0-9_-]{20,64}\z/', $code) === 1) {
            if ($cards->isRevoked($code)) {
                throw new DomainException(lang('TesKehadiran.scanRevoked'));
            }

            $applicant = $cards->resolve($code);
        }

        if ($applicant === null && ! $isUrl && mb_strlen($input) <= 30) {
            // The column collation is case-insensitive: "pmb-2027-0001" finds PMB-2027-0001.
            $applicant = model(RegistrationModel::class, false)->findByNumber($input);
        }

        if ($applicant === null) {
            return null;
        }

        return [
            'applicant' => $applicant,
            'schedule'  => (new TestSchedule())->forRegistration((int) $applicant['id']),
        ];
    }

    /**
     * Records the applicant's attendance: present (sets attended_at and
     * recorded_by), absent or finished (recorded_by; finished keeps the
     * arrival time) or pending (undo; clears both). Recording the status they
     * already have changes nothing and logs nothing. With $sessionId the seat
     * must be in that session (the roster of the page staff work on).
     *
     * @return array<string, mixed> the assignment row after the change, plus
     *                              'previous' (old status) and 'changed' (bool)
     *
     * @throws DomainException unknown status, unknown, deleted or cancelled applicant, not scheduled, other session
     */
    public function record(int $registrationId, string $status, int $staffId, ?int $sessionId = null): array
    {
        if (! in_array($status, self::RECORDABLE, true)) {
            throw new DomainException(lang('TesKehadiran.badStatus'));
        }

        $registrations = model(RegistrationModel::class, false);
        $applicant     = $registrations->find($registrationId);

        if ($applicant === null) {
            throw new DomainException(lang($registrations->withDeleted()->find($registrationId) === null ? 'TesKehadiran.notApplicant' : 'TesKehadiran.deleted'));
        }

        if ($applicant['status'] === 'cancelled') {
            throw new DomainException(lang('TesKehadiran.cancelled'));
        }

        $this->db->transException(true)->transStart();

        try {
            // Serialise two staff phones scanning the same card at once.
            $row = $this->db->query('SELECT * FROM ' . $this->db->protectIdentifiers('test_assignments', true) . ' WHERE registration_id = ? FOR UPDATE', [$registrationId])->getRowArray();

            if ($row === null) {
                throw new DomainException(lang('TesKehadiran.notScheduled'));
            }

            if ($sessionId !== null && (int) $row['session_id'] !== $sessionId) {
                throw new DomainException(lang('TesKehadiran.otherSession'));
            }

            $previous = (string) $row['status'];

            if ($previous === $status) {
                $this->db->transComplete();

                return $row + ['previous' => $previous, 'changed' => false];
            }

            $changes = match ($status) {
                TestAssignmentModel::PRESENT  => ['status' => $status, 'attended_at' => date('Y-m-d H:i:s'), 'recorded_by' => $staffId],
                TestAssignmentModel::ABSENT   => ['status' => $status, 'attended_at' => null, 'recorded_by' => $staffId],
                TestAssignmentModel::FINISHED => ['status' => $status, 'attended_at' => $row['attended_at'] ?? date('Y-m-d H:i:s'), 'recorded_by' => $staffId],
                default                       => ['status' => $status, 'attended_at' => null, 'recorded_by' => null],
            };

            $this->assignments->allowCallbacks(false)->update((int) $row['id'], $changes);
            $this->audit($applicant, (int) $row['session_id'], $previous, $status, $staffId);
            (new RegistrationStatus())->change($registrationId, 'test_status', self::AREA[$status], null, $staffId);
            $this->db->transComplete();
        } finally {
            $this->db->transException(false);
        }

        return array_merge($row, $changes, ['previous' => $previous, 'changed' => true]);
    }

    /**
     * After the session has ended, marks every participant still "Belum tes"
     * or "Dijadwalkan ulang" as absent. One audit event per applicant.
     *
     * @return int how many were marked
     *
     * @throws DomainException unknown session, session not ended yet
     */
    public function markRemainingAbsent(int $sessionId, int $staffId): int
    {
        $session = model(TestSessionModel::class)->find($sessionId);

        if ($session === null) {
            throw new DomainException(lang('TesKehadiran.notFound'));
        }

        if (! self::hasEnded($session)) {
            throw new DomainException(lang('TesKehadiran.notEnded'));
        }

        $this->db->transException(true)->transStart();

        try {
            $remaining = array_values(array_filter(
                $this->lockedParticipants($sessionId),
                static fn (array $row): bool => in_array($row['status'], [TestAssignmentModel::PENDING, TestAssignmentModel::RESCHEDULED], true),
            ));

            if ($remaining !== []) {
                $this->assignments->allowCallbacks(false)
                    ->whereIn('id', array_map(static fn (array $row): int => (int) $row['id'], $remaining))
                    ->set(['status' => TestAssignmentModel::ABSENT, 'attended_at' => null, 'recorded_by' => $staffId])
                    ->update();

                foreach ($remaining as $row) {
                    $this->audit($row, $sessionId, (string) $row['status'], TestAssignmentModel::ABSENT, $staffId, (int) $row['registration_id']);
                    (new RegistrationStatus())->change((int) $row['registration_id'], 'test_status', 'absent', null, $staffId);
                }
            }

            $this->db->transComplete();
        } finally {
            $this->db->transException(false);
        }

        return count($remaining);
    }

    /**
     * Participants of a session for the roster and the attendance sheet, in seat
     * order (no seat last, then registration order): assignment id, status,
     * seat_number, attended_at, registration_id, registration_number,
     * full_name, gender, class_name. Cancelled and deleted registrations are
     * left out (they no longer hold the seat, D-059).
     *
     * @return list<array<string, mixed>>
     */
    public function roster(int $sessionId): array
    {
        return $this->db->table('test_assignments a')
            ->select('a.id, a.registration_id, a.seat_number, a.status, a.attended_at, r.registration_number, s.full_name, s.gender, c.name AS class_name')
            ->join('registrations r', 'r.id = a.registration_id')
            ->join('students s', 's.id = r.student_id')
            ->join('class_types c', 'c.id = r.class_type_id', 'left')
            ->where('a.session_id', $sessionId)
            ->where('r.deleted_at', null)
            ->where('r.status <>', 'cancelled')
            ->orderBy('a.seat_number IS NULL', 'ASC', false)
            ->orderBy('a.seat_number', 'ASC')
            ->orderBy('r.id', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Counts of a roster: seated, present, absent, finished and pending
     * ("Belum tes" and "Dijadwalkan ulang").
     *
     * @param list<array<string, mixed>> $roster rows of roster()
     *
     * @return array{seated: int, present: int, absent: int, finished: int, pending: int}
     */
    public static function counts(array $roster): array
    {
        $counts = ['seated' => count($roster), 'present' => 0, 'absent' => 0, 'finished' => 0, 'pending' => 0];

        foreach ($roster as $row) {
            $key = match ((string) $row['status']) {
                TestAssignmentModel::PRESENT  => 'present',
                TestAssignmentModel::ABSENT   => 'absent',
                TestAssignmentModel::FINISHED => 'finished',
                default                       => 'pending',
            };
            $counts[$key]++;
        }

        return $counts;
    }

    /**
     * Seated participants of the academic year whose name contains $query (the
     * column's collation ignores letter case; % and _ match literally), today's sessions first, then by
     * date and time: registration_id, registration_number, full_name,
     * session_id, test_date, starts_at, ends_at, room_name, label.
     *
     * @return list<array<string, mixed>>
     */
    public function findByName(string $query, int $academicYearId, int $limit = 10): array
    {
        $today   = $this->db->escape(date('Y-m-d'));
        $escape  = $this->db->likeEscapeChar;
        $literal = str_replace([$escape, '%', '_'], [$escape . $escape, $escape . '%', $escape . '_'], $query);

        return $this->db->table('test_assignments a')
            ->select('a.registration_id, r.registration_number, s.full_name, ts.id AS session_id, ts.test_date, ts.starts_at, ts.ends_at, ts.label, rm.name AS room_name')
            ->join('registrations r', 'r.id = a.registration_id')
            ->join('students s', 's.id = r.student_id')
            ->join('test_sessions ts', 'ts.id = a.session_id')
            ->join('test_rooms rm', 'rm.id = ts.room_id')
            ->where('r.deleted_at', null)
            ->where('r.status <>', 'cancelled')
            ->where('ts.deleted_at', null)
            ->where('ts.academic_year_id', $academicYearId)
            ->like('s.full_name', $literal)
            ->orderBy('ts.test_date = ' . $today, 'DESC', false)
            ->orderBy('ts.test_date', 'ASC')
            ->orderBy('ts.starts_at', 'ASC')
            ->orderBy('s.full_name', 'ASC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    /**
     * Whether the session's end time has passed (server time).
     *
     * @param array<string, mixed> $session test_sessions row
     */
    public static function hasEnded(array $session): bool
    {
        return date('Y-m-d H:i:s') >= $session['test_date'] . ' ' . substr((string) $session['ends_at'], 0, 8);
    }

    /**
     * Whether the session is running now (between start and end, server time).
     *
     * @param array<string, mixed> $session test_sessions row
     */
    public static function isRunning(array $session): bool
    {
        $now = date('Y-m-d H:i:s');

        return $now >= $session['test_date'] . ' ' . substr((string) $session['starts_at'], 0, 8) && ! self::hasEnded($session);
    }

    /**
     * Current participants of the session (not cancelled, not deleted),
     * locked for the rest of the transaction.
     *
     * @return list<array<string, mixed>>
     */
    private function lockedParticipants(int $sessionId): array
    {
        $sql = $this->db->table('test_assignments a')
            ->select('a.id, a.registration_id, a.status, ap.registration_number')
            ->join('registrations ap', 'ap.id = a.registration_id')
            ->where('a.session_id', $sessionId)
            ->where('ap.deleted_at', null)
            ->where('ap.status <>', 'cancelled')
            ->orderBy('a.id', 'ASC')
            ->getCompiledSelect();

        return $this->db->query($sql . ' FOR UPDATE')->getResultArray();
    }

    /**
     * @param array<string, mixed> $applicant row with registration_number (and id unless $registrationId is given)
     */
    private function audit(array $applicant, int $sessionId, string $from, string $to, int $staffId, ?int $registrationId = null): void
    {
        service('audit')->log(
            'test_attendance',
            'registrations',
            $registrationId ?? (int) $applicant['id'],
            ['status' => $from],
            ['status' => $to, 'session_id' => $sessionId],
            lang('TesKehadiran.auditPresent', [
                (string) $applicant['registration_number'],
                lang('Status.test.' . $from),
                lang('Status.test.' . $to),
            ]),
            $staffId,
        );
    }
}
