<?php

declare(strict_types=1);

namespace Modules\Pengumuman\Services;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\I18n\Time;
use DomainException;
use Modules\Pendaftaran\Models\ClassTypeModel;
use Modules\Pengumuman\Models\AdmissionResultModel;
use Modules\Pengumuman\Models\AnnouncementModel;
use Throwable;

/**
 * Decides, approves and reopens admission results (overhaul stage 13, D-124, D-156). With ResultAudience and
 * Services\ResultPublisher the only writer of admission_results.
 *
 * - decide (pengumuman.kelola): saves outcome, class placed in and note as a draft with decided_by. A class is
 *   required for the outcomes in setting('Pengumuman.placedOutcomes') (a class id, or OWN_CLASS = each child's
 *   chosen class); other outcomes store no class. Approved or published results are locked and skipped;
 *   unchanged drafts are left alone. One audit event `result_decided` per written row.
 * - approve (pengumuman.setujui): draft → approved with approved_by/at (`result_approved`). A draft still
 *   attached to a visible announcement (reopened after it went live) is shown again at once and marked
 *   published (ResultPublisher::publishResults).
 * - reopen (pengumuman.setujui): approved or published → draft with a reason (`result_returned`); the dates
 *   are cleared and registrations.result_status goes back to `none`. A result on an announcement that is not
 *   visible yet is detached from it; on a visible one it stays attached but hidden (visibleForRegistration only
 *   shows approved and published results) until it is approved again.
 *
 * Only registrations of the given academic year that are not cancelled or deleted are accepted; any other id
 * refuses the whole call. Everything runs in one transaction. Refusals throw DomainException with a friendly
 * Indonesian message.
 */
class ResultDecider
{
    /**
     * Class choice "each child's chosen class" (bulk decisions).
     */
    public const OWN_CLASS = 'pilihan';

    public const REASON_MIN = 5;
    public const REASON_MAX = 255;

    private BaseConnection $db;

    public function __construct(private readonly int $yearId, ?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Field errors of a decision (keys hasil, kelas, catatan), empty when it may be saved.
     *
     * @return array<string, string>
     */
    public static function check(string $outcome, string $class, string $note): array
    {
        $errors   = [];
        $outcomes = self::outcomes();

        if (! isset($outcomes[$outcome])) {
            $errors['hasil'] = lang('HasilSeleksi.outcomeRequired');
        } elseif (self::isPlaced($outcome)) {
            if ($class === '') {
                $errors['kelas'] = lang('HasilSeleksi.classRequired');
            } elseif ($class !== self::OWN_CLASS && (! ctype_digit($class) || ! in_array((int) $class, self::activeClassIds(), true))) {
                $errors['kelas'] = lang('HasilSeleksi.classRequired');
            }
        }

        if (mb_strlen($note) > AdmissionResultModel::NOTE_MAX) {
            $errors['catatan'] = lang('HasilSeleksi.noteTooLong', [AdmissionResultModel::NOTE_MAX]);
        }

        return $errors;
    }

    /**
     * Saves the decision for every given registration (see the class comment).
     *
     * @param list<int> $registrationIds
     *
     * @return array{saved: int, unchanged: int, locked: int}
     *
     * @throws DomainException
     */
    public function decide(array $registrationIds, string $outcome, string $class, string $note, int $userId): array
    {
        $outcome = trim($outcome);
        $class   = trim($class);
        $note    = trim($note);
        $errors  = self::check($outcome, $class, $note);

        if ($errors !== []) {
            throw new DomainException((string) reset($errors));
        }

        $placed = self::isPlaced($outcome);
        $label  = AdmissionResultModel::outcomeLabel($outcome);
        $names  = self::classNames();

        return $this->transaction(function () use ($registrationIds, $outcome, $class, $note, $userId, $placed, $label, $names): array {
            $count   = ['saved' => 0, 'unchanged' => 0, 'locked' => 0];
            $model   = model(AdmissionResultModel::class, false);
            $regs    = $this->registrations($registrationIds);
            $results = $model->forRegistrations(array_keys($regs));

            foreach ($regs as $registrationId => $reg) {
                $existing = $results[$registrationId] ?? null;

                if ($existing !== null && $existing['status'] !== AdmissionResultModel::DRAFT) {
                    $count['locked']++;

                    continue;
                }

                $classId = ! $placed ? null : ($class === self::OWN_CLASS ? (int) $reg['class_type_id'] : (int) $class);
                $values  = [
                    'outcome'       => $outcome,
                    'class_type_id' => $classId,
                    'note'          => $note === '' ? null : $note,
                ];

                if ($existing !== null && $existing['outcome'] === $values['outcome']
                    && ($existing['class_type_id'] === null ? null : (int) $existing['class_type_id']) === $classId
                    && ($existing['note'] ?? null) === $values['note']) {
                    $count['unchanged']++;

                    continue;
                }

                $values += ['status' => AdmissionResultModel::DRAFT, 'decided_by' => $userId];

                if ($existing === null) {
                    $id = (int) $model->insert($values + ['registration_id' => $registrationId]);
                } else {
                    $id = (int) $existing['id'];
                    $model->update($id, $values);
                }

                service('audit')->log(
                    'result_decided',
                    'admission_results',
                    $id,
                    $existing === null ? null : self::auditValues($existing, $names),
                    self::auditValues($values, $names),
                    lang('HasilSeleksi.auditDecided', [$reg['registration_number'], $reg['full_name'], $label]),
                    $userId,
                );
                $count['saved']++;
            }

            return $count;
        });
    }

    /**
     * Draft → approved for every given registration that has a draft; the others are skipped.
     *
     * @param list<int> $registrationIds
     *
     * @return array{approved: int, skipped: int, published: int}
     *
     * @throws DomainException
     */
    public function approve(array $registrationIds, int $userId): array
    {
        return $this->transaction(function () use ($registrationIds, $userId): array {
            $now     = Time::now()->toDateTimeString();
            $count   = ['approved' => 0, 'skipped' => 0, 'published' => 0];
            $model   = model(AdmissionResultModel::class, false);
            $regs    = $this->registrations($registrationIds);
            $results = $model->forRegistrations(array_keys($regs));
            $shown   = [];

            foreach ($regs as $registrationId => $reg) {
                $result = $results[$registrationId] ?? null;

                if ($result === null || $result['status'] !== AdmissionResultModel::DRAFT) {
                    $count['skipped']++;

                    continue;
                }

                $model->update((int) $result['id'], [
                    'status'      => AdmissionResultModel::APPROVED,
                    'approved_by' => $userId,
                    'approved_at' => $now,
                ]);
                service('audit')->log(
                    'result_approved',
                    'admission_results',
                    (int) $result['id'],
                    ['status' => lang('Status.admission.draft')],
                    ['status' => lang('Status.admission.approved')],
                    lang('HasilSeleksi.auditApproved', [$reg['registration_number'], $reg['full_name']]),
                    $userId,
                );
                $count['approved']++;

                if ($result['announcement_id'] !== null) {
                    $shown[(int) $result['announcement_id']] = true;
                }
            }

            foreach (array_keys($shown) as $announcementId) {
                $announcement = model(AnnouncementModel::class, false)->find($announcementId);

                if (AnnouncementModel::isVisible($announcement, $now)) {
                    $count['published'] += (new ResultPublisher())->publishResults($announcementId, $now);
                }
            }

            return $count;
        });
    }

    /**
     * Approved or published → draft (see the class comment).
     *
     * @return array{detached: bool, staysHidden: bool}
     *
     * @throws DomainException
     */
    public function reopen(int $registrationId, string $reason, int $userId): array
    {
        $reason = trim($reason);

        if (mb_strlen($reason) < self::REASON_MIN) {
            throw new DomainException(lang('HasilSeleksi.reasonRequired'));
        }

        if (mb_strlen($reason) > self::REASON_MAX) {
            throw new DomainException(lang('HasilSeleksi.reasonTooLong', [self::REASON_MAX]));
        }

        return $this->transaction(function () use ($registrationId, $reason, $userId): array {
            $reg    = $this->registrations([$registrationId])[$registrationId];
            $model  = model(AdmissionResultModel::class, false);
            $result = $model->forRegistration($registrationId);

            if ($result === null || $result['status'] === AdmissionResultModel::DRAFT) {
                throw new DomainException(lang('HasilSeleksi.notReopenable', [$reg['full_name']]));
            }

            $announcement = $result['announcement_id'] === null ? null : model(AnnouncementModel::class, false)->find((int) $result['announcement_id']);
            $visible      = AnnouncementModel::isVisible($announcement);
            $values       = [
                'status'       => AdmissionResultModel::DRAFT,
                'approved_by'  => null,
                'approved_at'  => null,
                'published_at' => null,
            ];

            if (! $visible) {
                $values += ['announcement_id' => null, 'publish_at' => null];
            }

            $model->update((int) $result['id'], $values);
            $this->db->table('registrations')->where('id', $registrationId)->update([
                'result_status' => 'none',
                'updated_at'    => Time::now()->toDateTimeString(),
            ]);

            service('audit')->log(
                'result_returned',
                'admission_results',
                (int) $result['id'],
                ['status' => lang('Status.admission.' . $result['status'])],
                ['status' => lang('Status.admission.draft'), 'reason' => $reason],
                lang('HasilSeleksi.auditReturned', [$reg['registration_number'], $reg['full_name'], $reason]),
                $userId,
            );

            return ['detached' => ! $visible && $result['announcement_id'] !== null, 'staysHidden' => $visible];
        });
    }

    /**
     * Outcome codes => labels from settings.
     *
     * @return array<string, string>
     */
    public static function outcomes(): array
    {
        $out = [];

        foreach ((array) setting('Pengumuman.outcomes') as $code => $label) {
            $out[(string) $code] = (string) $label;
        }

        return $out;
    }

    public static function isPlaced(string $outcome): bool
    {
        return in_array($outcome, array_map('strval', (array) setting('Pengumuman.placedOutcomes')), true);
    }

    /**
     * @return list<int>
     */
    public static function activeClassIds(): array
    {
        return array_map(static fn (array $c): int => (int) $c['id'], model(ClassTypeModel::class, false)->active());
    }

    /**
     * The given registrations of the year (not cancelled, not deleted) with number and name, keyed by id.
     *
     * @param list<int> $registrationIds
     *
     * @return array<int, array<string, mixed>>
     *
     * @throws DomainException when an id is not one of them
     */
    private function registrations(array $registrationIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $registrationIds)));

        if ($ids === [] || in_array(0, $ids, true)) {
            throw new DomainException(lang('HasilSeleksi.notInList'));
        }

        $rows = [];

        foreach (array_chunk($ids, 500) as $chunk) {
            $found = $this->db->table('registrations r')
                ->select('r.id, r.registration_number, r.class_type_id, s.full_name')
                ->join('students s', 's.id = r.student_id')
                ->whereIn('r.id', $chunk)
                ->where('r.academic_year_id', $this->yearId)
                ->where('r.deleted_at', null)
                ->where('r.status <>', 'cancelled')
                ->get()->getResultArray();

            foreach ($found as $row) {
                $rows[(int) $row['id']] = $row;
            }
        }

        if (count($rows) !== count($ids)) {
            throw new DomainException(lang('HasilSeleksi.notInList'));
        }

        ksort($rows);

        return $rows;
    }

    /**
     * @return array<int, string>
     */
    private static function classNames(): array
    {
        return array_map('strval', array_column(model(ClassTypeModel::class, false)->withDeleted()->findAll(), 'name', 'id'));
    }

    /**
     * Readable values for the audit log (labels, not codes).
     *
     * @param array<string, mixed> $row
     * @param array<int, string>   $classes
     *
     * @return array<string, string|null>
     */
    private static function auditValues(array $row, array $classes): array
    {
        return [
            'outcome'       => AdmissionResultModel::outcomeLabel((string) $row['outcome']),
            'class_type_id' => $row['class_type_id'] === null ? null : ($classes[(int) $row['class_type_id']] ?? (string) $row['class_type_id']),
            'note'          => $row['note'] ?? null,
        ];
    }

    /**
     * @template T
     *
     * @param callable(): T $work
     *
     * @return T
     */
    private function transaction(callable $work): mixed
    {
        $this->db->transBegin();

        try {
            $result = $work();
        } catch (Throwable $e) {
            $this->db->transRollback();
            ResultPublisher::forget();

            throw $e;
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            ResultPublisher::forget();

            throw new DomainException(lang('HasilSeleksi.saveFailed'));
        }

        $this->db->transCommit();
        ResultPublisher::announce();

        return $result;
    }
}
