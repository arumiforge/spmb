<?php

declare(strict_types=1);

namespace Modules\DaftarUlang\Services;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\I18n\Time;
use DomainException;
use Modules\DaftarUlang\Libraries\WorkspaceTabs;
use Modules\DaftarUlang\Models\ReregistrationModel;
use Modules\Pendaftaran\Models\RegistrationModel;
use Modules\Pendaftaran\Services\RegistrationStatus;
use Throwable;

/**
 * The re-registration status of one registration (D-127, D-160), mirrored in registrations.reregistration_status
 * through RegistrationStatus::change (history + event). Every action runs in one transaction with the
 * reregistrations row locked (SELECT … FOR UPDATE), refuses registrations that may not re-register
 * (Libraries\Eligibility) and writes the audit events of Config/Audit.php:
 *
 * - start: belum → dalam_proses (also automatic on the first paper original received);
 * - confirm: dalam_proses → sudah when nothing blocks (Ringkasan's list); with blockers only for
 *   daftar-ulang.setujui with an exception reason; sets confirmed_at/by and the proof number
 *   DU-<first year>-<0001> from the locked counter "proof:<academic_year_id>" (never reused, kept on reopen);
 * - withdraw (mengundurkan_diri) and cancel (batal) from belum or dalam_proses, with a reason;
 * - reopen (daftar-ulang.setujui): sudah, mengundurkan_diri or batal → dalam_proses, with a reason;
 * - notes: the staff notes.
 */
final class ReregistrationService
{
    public const REASON_MIN = 5;
    public const REASON_MAX = 255;
    public const NOTES_MAX  = 2000;

    private readonly BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Error for a reason field (too short or too long), or null when it is fine.
     */
    public static function checkReason(string $reason): ?string
    {
        $length = mb_strlen(trim($reason));

        if ($length < self::REASON_MIN) {
            return lang('DaftarUlang.reasonRequired', [self::REASON_MIN]);
        }

        return $length > self::REASON_MAX ? lang('DaftarUlang.reasonTooLong', [self::REASON_MAX]) : null;
    }

    /**
     * The registration (RegistrationModel::withStudent row) when it exists and may re-register.
     *
     * @return array<string, mixed>
     *
     * @throws DomainException unknown, deleted or not eligible
     */
    public static function eligibleRegistration(int $registrationId): array
    {
        $row = model(RegistrationModel::class, false)->withStudent($registrationId)
            ?? throw new DomainException(lang('DaftarUlang.notFound'));
        $reason = Lookup::reason($row);

        if ($reason !== null) {
            throw new DomainException(lang('DaftarUlang.refused', [$reason]));
        }

        return $row;
    }

    /**
     * What still blocks "sudah": required paper originals not received, then every workspace tab's blockers.
     *
     * @param array<string, mixed> $registration registrations row (fresh)
     *
     * @return list<string>
     */
    public static function blockers(array $registration): array
    {
        $out = [];

        if (($registration['administration_status'] ?? '') !== 'ditutup') {
            $missing = (new PaperOriginals())->missingRequired((int) $registration['id']);

            if ($missing !== []) {
                $out[] = lang('DaftarUlang.blockerOriginals', [implode(', ', $missing)]);
            }
        }

        return [...$out, ...WorkspaceTabs::blockers($registration)];
    }

    /**
     * belum → dalam_proses. Returns false when it was already started (nothing written).
     *
     * @throws DomainException not eligible, or already closed
     */
    public function start(int $registrationId, int $by): bool
    {
        self::eligibleRegistration($registrationId);

        return $this->atomically(function () use ($registrationId, $by): bool {
            $row = $this->lock($registrationId);

            if ($row['status'] === ReregistrationModel::DALAM_PROSES) {
                return false;
            }

            if ($row['status'] !== ReregistrationModel::BELUM) {
                throw new DomainException(lang('DaftarUlang.closedAlready'));
            }

            $this->startLocked($row, $by);

            return true;
        });
    }

    /**
     * Starts a re-registration that is still "belum" (the first paper original received). Call inside a
     * transaction; returns false when it had already started or is closed.
     */
    public function startIfNew(int $registrationId, int $by): bool
    {
        $row = $this->lock($registrationId);

        if ($row['status'] !== ReregistrationModel::BELUM) {
            return false;
        }

        $this->startLocked($row, $by);

        return true;
    }

    /**
     * dalam_proses → sudah. With blockers only when $mayExcept (daftar-ulang.setujui) and with a reason.
     *
     * @return array{proofNumber: string, exception: bool}
     *
     * @throws DomainException not eligible, wrong status, blockers without permission or reason
     */
    public function confirm(int $registrationId, int $by, bool $mayExcept, string $reason = ''): array
    {
        self::eligibleRegistration($registrationId);
        $reason = trim($reason);

        return $this->atomically(function () use ($registrationId, $by, $mayExcept, $reason): array {
            $row = $this->lock($registrationId);

            if ($row['status'] !== ReregistrationModel::DALAM_PROSES) {
                throw new DomainException(lang($row['status'] === ReregistrationModel::BELUM ? 'DaftarUlang.notStarted' : 'DaftarUlang.closedAlready'));
            }

            $registration = model(RegistrationModel::class, false)->withStudent($registrationId);
            $blockers     = self::blockers((array) $registration);
            $exception    = $blockers !== [];

            if ($exception && ! $mayExcept) {
                throw new DomainException(lang('DaftarUlang.blockedNoRight'));
            }

            if ($exception && self::checkReason($reason) !== null) {
                throw new DomainException((string) self::checkReason($reason));
            }

            $proof = $row['proof_number'] !== null && $row['proof_number'] !== ''
                ? (string) $row['proof_number']
                : $this->nextProofNumber((int) $registration['academic_year_id'], (string) $registration['academic_year']);
            $now = Time::now()->toDateTimeString();

            model(ReregistrationModel::class, false)->update((int) $row['id'], [
                'status'           => ReregistrationModel::SUDAH,
                'exception_reason' => $exception ? $reason : null,
                'confirmed_at'     => $now,
                'confirmed_by'     => $by,
                'proof_number'     => $proof,
            ]);

            if ($exception) {
                service('audit')->log('reregistration_exception', 'reregistrations', (int) $row['id'], ['exception_reason' => $row['exception_reason']], ['exception_reason' => $reason], mb_substr(lang('DaftarUlang.auditBlockers', [implode(' ', $blockers)]), 0, 255), $by);
            }

            service('audit')->log('reregistration_confirmed', 'reregistrations', (int) $row['id'], ['status' => $row['status']], ['status' => ReregistrationModel::SUDAH, 'proof_number' => $proof], null, $by);
            (new RegistrationStatus())->change($registrationId, 'reregistration_status', ReregistrationModel::SUDAH, $exception ? $reason : null, $by);

            return ['proofNumber' => $proof, 'exception' => $exception];
        });
    }

    /**
     * belum or dalam_proses → mengundurkan_diri, with a reason.
     *
     * @throws DomainException
     */
    public function withdraw(int $registrationId, string $reason, int $by): void
    {
        $this->stop($registrationId, ReregistrationModel::MUNDUR, 'reregistration_withdrawn', $reason, $by);
    }

    /**
     * belum or dalam_proses → batal, with a reason.
     *
     * @throws DomainException
     */
    public function cancel(int $registrationId, string $reason, int $by): void
    {
        $this->stop($registrationId, ReregistrationModel::BATAL, 'reregistration_cancelled', $reason, $by);
    }

    /**
     * sudah, mengundurkan_diri or batal → dalam_proses, with a reason (daftar-ulang.setujui). The proof number
     * stays for the next confirmation.
     *
     * @throws DomainException
     */
    public function reopen(int $registrationId, string $reason, int $by): void
    {
        self::eligibleRegistration($registrationId);
        $reason = trim($reason);
        $error  = self::checkReason($reason);

        if ($error !== null) {
            throw new DomainException($error);
        }

        $this->atomically(function () use ($registrationId, $reason, $by): void {
            $row = $this->lock($registrationId);

            if (! in_array($row['status'], ReregistrationModel::CLOSED, true)) {
                throw new DomainException(lang('DaftarUlang.notClosed'));
            }

            model(ReregistrationModel::class, false)->update((int) $row['id'], [
                'status'           => ReregistrationModel::DALAM_PROSES,
                'exception_reason' => null,
                'confirmed_at'     => null,
                'confirmed_by'     => null,
                'started_at'       => $row['started_at'] ?? Time::now()->toDateTimeString(),
                'started_by'       => $row['started_by'] ?? $by,
            ]);
            service('audit')->log('reregistration_reopened', 'reregistrations', (int) $row['id'], ['status' => $row['status'], 'exception_reason' => $row['exception_reason']], ['status' => ReregistrationModel::DALAM_PROSES], $reason, $by);
            (new RegistrationStatus())->change($registrationId, 'reregistration_status', ReregistrationModel::DALAM_PROSES, $reason, $by);
        });
    }

    /**
     * Saves the staff notes. Returns false when nothing changed.
     *
     * @throws DomainException not eligible, too long
     */
    public function saveNotes(int $registrationId, string $notes, int $by): bool
    {
        self::eligibleRegistration($registrationId);
        $notes = trim(str_replace("\r\n", "\n", $notes));

        if (mb_strlen($notes) > self::NOTES_MAX) {
            throw new DomainException(lang('DaftarUlang.notesTooLong', [self::NOTES_MAX]));
        }

        return $this->atomically(function () use ($registrationId, $notes, $by): bool {
            $row = $this->lock($registrationId);
            $old = $row['notes'] === null ? '' : (string) $row['notes'];
            $new = $notes === '' ? null : $notes;

            if ($old === $notes) {
                return false;
            }

            model(ReregistrationModel::class, false)->update((int) $row['id'], ['notes' => $new]);
            service('audit')->log('updated', 'reregistrations', (int) $row['id'], ['notes' => $row['notes']], ['notes' => $new], null, $by);

            return true;
        });
    }

    /**
     * The next proof number of an academic year: locks the counter row "proof:<academic_year_id>" (created on
     * first use), skips numbers that already exist, and stores the new last number. Call inside the transaction
     * that saves the number.
     */
    public function nextProofNumber(int $academicYearId, string $yearCode): string
    {
        $table = $this->db->prefixTable('registration_counters');
        $scope = 'proof:' . $academicYearId;

        return $this->atomically(function () use ($table, $scope, $yearCode): string {
            $row = $this->db->query("SELECT last_number FROM {$table} WHERE scope = ? FOR UPDATE", [$scope])->getRowArray();

            if ($row === null) {
                $this->db->query("INSERT IGNORE INTO {$table} (scope, last_number, updated_at) VALUES (?, 0, ?)", [$scope, date('Y-m-d H:i:s')]);
                $row = $this->db->query("SELECT last_number FROM {$table} WHERE scope = ? FOR UPDATE", [$scope])->getRowArray();
            }

            $sequence = (int) ($row['last_number'] ?? 0);

            do {
                $sequence++;
                $number = self::proofNumber($yearCode, $sequence);
            } while ($this->db->table('reregistrations')->where('proof_number', $number)->countAllResults() > 0);

            $this->db->query("UPDATE {$table} SET last_number = ?, updated_at = ? WHERE scope = ?", [$sequence, date('Y-m-d H:i:s'), $scope]);

            return $number;
        });
    }

    /**
     * "DU-2027-0001" for the academic year "2027/2028" and sequence 1.
     */
    public static function proofNumber(string $yearCode, int $sequence): string
    {
        return sprintf('DU-%d-%04d', (int) substr($yearCode, 0, 4), $sequence);
    }

    /**
     * The reregistrations row of a registration, created as "belum" when missing, locked for this transaction.
     *
     * @return array<string, mixed>
     */
    public function lock(int $registrationId): array
    {
        $table = $this->db->prefixTable('reregistrations');
        $row   = $this->db->query("SELECT * FROM {$table} WHERE registration_id = ? FOR UPDATE", [$registrationId])->getRowArray();

        if ($row === null) {
            $now = date('Y-m-d H:i:s');
            // Two desks opening the same child at once: INSERT IGNORE lets one win, then both lock the row.
            $this->db->query("INSERT IGNORE INTO {$table} (registration_id, status, created_at, updated_at) VALUES (?, ?, ?, ?)", [$registrationId, ReregistrationModel::BELUM, $now, $now]);
            $row = $this->db->query("SELECT * FROM {$table} WHERE registration_id = ? FOR UPDATE", [$registrationId])->getRowArray();
        }

        return (array) $row;
    }

    /**
     * Runs $work in a transaction (nested ones join the caller's): commits on success, rolls back and rethrows
     * on any exception.
     *
     * @template T
     *
     * @param callable(): T $work
     *
     * @return T
     */
    public function atomically(callable $work): mixed
    {
        $this->db->transBegin();

        try {
            $result = $work();
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        $this->db->transCommit();

        return $result;
    }

    /**
     * @param array<string, mixed> $row locked reregistrations row with status belum
     */
    private function startLocked(array $row, int $by): void
    {
        $now = Time::now()->toDateTimeString();

        model(ReregistrationModel::class, false)->update((int) $row['id'], [
            'status'     => ReregistrationModel::DALAM_PROSES,
            'started_at' => $now,
            'started_by' => $by,
        ]);
        service('audit')->log('reregistration_started', 'reregistrations', (int) $row['id'], ['status' => $row['status']], ['status' => ReregistrationModel::DALAM_PROSES], null, $by);
        (new RegistrationStatus())->change((int) $row['registration_id'], 'reregistration_status', ReregistrationModel::DALAM_PROSES, null, $by);
    }

    /**
     * belum or dalam_proses → $status (mengundurkan_diri or batal) with a reason.
     *
     * @throws DomainException
     */
    private function stop(int $registrationId, string $status, string $event, string $reason, int $by): void
    {
        self::eligibleRegistration($registrationId);
        $reason = trim($reason);
        $error  = self::checkReason($reason);

        if ($error !== null) {
            throw new DomainException($error);
        }

        $this->atomically(function () use ($registrationId, $status, $event, $reason, $by): void {
            $row = $this->lock($registrationId);

            if (! in_array($row['status'], [ReregistrationModel::BELUM, ReregistrationModel::DALAM_PROSES], true)) {
                throw new DomainException(lang('DaftarUlang.closedAlready'));
            }

            model(ReregistrationModel::class, false)->update((int) $row['id'], ['status' => $status, 'exception_reason' => $reason]);
            service('audit')->log($event, 'reregistrations', (int) $row['id'], ['status' => $row['status']], ['status' => $status, 'exception_reason' => $reason], $reason, $by);
            (new RegistrationStatus())->change($registrationId, 'reregistration_status', $status, $reason, $by);
        });
    }
}
