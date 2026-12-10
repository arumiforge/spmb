<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Services;

use CodeIgniter\Events\Events;
use CodeIgniter\Model;
use DateTimeImmutable;
use InvalidArgumentException;
use Modules\Berkas\Services\UploadDrafts;
use Modules\Pendaftaran\Exceptions\RegistrationClosed;
use Modules\Pendaftaran\Exceptions\StatementsMissing;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Pendaftaran\Models\ClassStatementModel;
use Modules\Pendaftaran\Models\ClassTypeModel;
use Modules\Pendaftaran\Models\ConsentRecordModel;
use Modules\Pendaftaran\Models\GuardianModel;
use Modules\Pendaftaran\Models\RegistrationModel;
use Modules\Pendaftaran\Models\RegistrationWaveModel;
use Modules\Pendaftaran\Models\StudentModel;
use RuntimeException;
use Throwable;

/**
 * Registrations on the ERD (D-115…D-121, D-133): one transaction issues the number and saves the
 * student, guardians, registration, the ticked statements and the first history entry; class and wave
 * changes need a reason and keep the number; status changes go through RegistrationStatus. Every write
 * goes through audited models (D-015).
 *
 * Events for other modules: registration_created(array $registration), plus
 * registration_status_changed from RegistrationStatus.
 */
class RegistrationService
{
    public const METHODS  = ['mandiri', 'dibantu'];
    public const CHANNELS = ['public', 'admin'];
    public const OWNERS   = ['father', 'mother', 'guardian', 'other'];

    /**
     * Registration columns a form may fill (the rest is set by the service).
     */
    public const REGISTRATION_FIELDS = [
        'origin_school_id', 'origin_school_name', 'origin_school_npsn', 'origin_school_type', 'graduation_year', 'has_guardian',
        'contact_phone', 'contact_phone_owner', 'alt_phone', 'contact_email',
    ];

    public function __construct(
        private ?RegistrationModel $registrations = null,
        private ?StudentModel $students = null,
        private ?GuardianModel $guardians = null,
        private ?RegistrationWaveModel $waves = null,
    ) {
        $this->registrations ??= model(RegistrationModel::class, false);
        $this->students ??= model(StudentModel::class, false);
        $this->guardians ??= model(GuardianModel::class, false);
        $this->waves ??= model(RegistrationWaveModel::class, false);
    }

    /**
     * Registers a child for the current academic year.
     *
     * $data: student columns (StudentModel::FIELDS), registration columns (REGISTRATION_FIELDS),
     * 'class_type_id', 'method' (mandiri|dibantu), 'guardians' => ['father' => [...], 'mother' => [...],
     * 'guardian' => [...]] with guardians columns, 'statements' => list of ticked class_statements ids,
     * and for the backup form 'notes'.
     *
     * $options: 'channel' public|admin (default public), 'staff_id', 'wave_id' (backup form only; else
     * the wave open now), 'at' (DateTimeImmutable, tests), 'ip', 'user_agent', 'draft_token' (the public
     * form's upload drafts, D-118: attached as the registration's documents inside the same transaction,
     * so a failure keeps the drafts and issues no number; only while the Berkas module is on).
     *
     * @param array<string, mixed> $data
     * @param array<string, mixed> $options
     *
     * @return array{registration: array<string, mixed>, token: string, duplicates: list<array<string, mixed>>}
     *
     * @throws InvalidArgumentException unknown class, method or channel
     * @throws RegistrationClosed       no wave open (public), switched off or full
     * @throws StatementsMissing        a required statement was not ticked
     */
    public function register(array $data, array $options = []): array
    {
        $channel = (string) ($options['channel'] ?? 'public');
        $method  = (string) ($data['method'] ?? ($channel === 'admin' ? 'dibantu' : 'mandiri'));
        $staffId = isset($options['staff_id']) ? (int) $options['staff_id'] : null;
        $at      = $options['at'] ?? new DateTimeImmutable('now');

        if (! in_array($channel, self::CHANNELS, true) || ! in_array($method, self::METHODS, true)) {
            throw new InvalidArgumentException('Unknown channel or method.');
        }

        $year  = model(AcademicYearModel::class, false)->currentOrFail();
        $class = model(ClassTypeModel::class, false)->find((int) ($data['class_type_id'] ?? 0));

        if ($class === null || (int) $class['is_active'] !== 1) {
            throw new InvalidArgumentException(lang('Pendaftaran.classInactive'));
        }

        $wave       = $this->pickWave((int) $year['id'], $channel, $options, $at);
        $statements = $this->checkStatements((int) $class['id'], (array) ($data['statements'] ?? []));

        $student             = array_intersect_key($data, array_flip(StudentModel::FIELDS));
        $student['name_key'] = DuplicateChecker::nameKey((string) ($student['full_name'] ?? ''));
        $duplicates          = (new DuplicateChecker())->find($student, (int) $year['id']);
        $token               = self::newToken();

        $row = array_intersect_key($data, array_flip(self::REGISTRATION_FIELDS)) + [
            'academic_year_id'    => (int) $year['id'],
            'wave_id'             => (int) $wave['id'],
            'initial_wave_number' => (int) $wave['number'],
            'class_type_id'       => (int) $class['id'],
            'initial_class_code'  => (int) $class['code'],
            'method'              => $method,
            'channel'             => $channel,
            'status'              => 'registered',
            'possible_duplicate'  => $duplicates === [] ? 0 : 1,
            'access_token_hash'   => hash('sha256', $token),
            'notes'               => $channel === 'admin' ? ($data['notes'] ?? null) : null,
            'created_by'          => $channel === 'admin' ? $staffId : null,
            'registered_at'       => $at->format('Y-m-d H:i:s'),
        ];
        $row['has_guardian']        = empty($row['has_guardian']) ? 0 : 1;
        $row['contact_phone_owner'] = in_array($row['contact_phone_owner'] ?? null, self::OWNERS, true) ? $row['contact_phone_owner'] : 'other';

        $db = db_connect();
        $db->transBegin();

        try {
            $row['registration_number'] = (new RegistrationNumber($db))->next($year, (int) $wave['number'], (int) $class['code']);
            $row['student_id']          = $this->insert($this->students, $student);
            $this->saveGuardians($row['student_id'], (array) ($data['guardians'] ?? []), (bool) $row['has_guardian']);
            $id = $this->insert($this->registrations, $row);

            if (($options['draft_token'] ?? '') !== '' && service('modules')->isEnabled('Berkas')) {
                (new UploadDrafts())->attach((string) $options['draft_token'], $row + ['id' => $id], $channel === 'admin' ? $staffId : null);
            }

            $this->recordConsent($id, $statements, $options, $at);
            (new RegistrationHistory())->record($id, 'status', null, 'registered', null, $staffId);
            service('audit')->log('registration_created', 'registrations', $id, null, [
                'registration_number' => $row['registration_number'],
                'class_type_id'       => $row['class_type_id'],
                'wave_id'             => $row['wave_id'],
                'method'              => $method,
                'channel'             => $channel,
                'possible_duplicate'  => $row['possible_duplicate'],
            ], 'Pendaftaran baru ' . $row['registration_number'], $staffId);
        } catch (Throwable $e) {
            $db->transRollback();

            throw $e;
        }

        $db->transCommit();

        $registration = $this->registrations->withStudent($id);
        Events::trigger('registration_created', $registration);

        return ['registration' => $registration, 'token' => $token, 'duplicates' => $duplicates];
    }

    /**
     * Why the public form cannot take a registration now, or null when it can: 'switched_off',
     * 'no_wave' (also without a current academic year), 'full' or 'sequence_full' (the year's numbers
     * are used up, D-117).
     */
    public function publicClosedReason(?DateTimeImmutable $at = null): ?string
    {
        if (! setting('Pendaftaran.onlineOpen')) {
            return 'switched_off';
        }

        $year = model(AcademicYearModel::class, false)->current();
        $wave = $year === null ? null : (new WaveResolver($this->waves))->resolve((int) $year['id'], $at);

        if ($wave === null) {
            return 'no_wave';
        }

        if ($this->waves->isFull($wave)) {
            return 'full';
        }

        return (new RegistrationNumber())->usage((int) $year['id'])['full'] ? 'sequence_full' : null;
    }

    /**
     * Saves changed student and registration fields (guardians under 'guardians'). Recomputes the name
     * key and flags a possible duplicate when identity fields now match another registration.
     *
     * @param array<string, mixed> $changes
     *
     * @return array<string, mixed> The registration (withStudent)
     */
    public function update(int $id, array $changes): array
    {
        $current = $this->registrations->withStudent($id) ?? throw new InvalidArgumentException('Registration not found: ' . $id);
        $student = array_intersect_key($changes, array_flip(StudentModel::FIELDS));
        $reg     = array_intersect_key($changes, array_flip([...self::REGISTRATION_FIELDS, 'method', 'notes']));

        if (array_key_exists('full_name', $student)) {
            $student['name_key'] = DuplicateChecker::nameKey((string) $student['full_name']);
        }

        $identity = array_intersect_key($student, array_flip(['nik', 'nisn', 'name_key', 'birth_date']));

        if ($identity !== [] && array_diff_assoc(array_map('strval', $identity), array_map('strval', array_intersect_key($current, $identity))) !== []
            && (new DuplicateChecker())->find($student + $current, (int) $current['academic_year_id'], $id) !== []) {
            $reg['possible_duplicate'] = 1;
        }

        $student = self::changed($current, $student);
        $reg     = self::changed($current, $reg);

        if ($student !== []) {
            $this->students->update((int) $current['student_id'], $student);
        }

        if ($reg !== []) {
            $this->registrations->update($id, $reg);
        }

        if (isset($changes['guardians']) && is_array($changes['guardians'])) {
            $this->saveGuardians((int) $current['student_id'], $changes['guardians'], (bool) ($reg['has_guardian'] ?? $current['has_guardian']));
        }

        return $this->registrations->withStudent($id);
    }

    /**
     * Moves a registration to another class (D-115). The reason is required; the number and the initial
     * class code stay.
     */
    public function changeClass(int $id, int $classTypeId, string $reason, ?int $by = null): void
    {
        $current = $this->registrations->find($id) ?? throw new InvalidArgumentException('Registration not found: ' . $id);
        $class   = model(ClassTypeModel::class, false)->find($classTypeId) ?? throw new InvalidArgumentException(lang('Pendaftaran.classInactive'));
        $this->assertReason($reason);

        if ((int) $current['class_type_id'] === (int) $class['id']) {
            return;
        }

        $this->registrations->update($id, ['class_type_id' => (int) $class['id']]);
        (new RegistrationHistory())->record($id, 'class', (int) $current['class_type_id'], (int) $class['id'], $reason, $by);
    }

    /**
     * Moves a registration to another wave of its academic year (D-121). The reason is required; the
     * number and the initial wave number stay.
     */
    public function changeWave(int $id, int $waveId, string $reason, ?int $by = null): void
    {
        $current = $this->registrations->find($id) ?? throw new InvalidArgumentException('Registration not found: ' . $id);
        $wave    = $this->waves->find($waveId);
        $this->assertReason($reason);

        if ($wave === null || (int) $wave['academic_year_id'] !== (int) $current['academic_year_id']) {
            throw new InvalidArgumentException('Wave does not belong to the academic year.');
        }

        if ((int) $current['wave_id'] === (int) $wave['id']) {
            return;
        }

        $this->registrations->update($id, ['wave_id' => (int) $wave['id']]);
        (new RegistrationHistory())->record($id, 'wave', (int) $current['wave_id'], (int) $wave['id'], $reason, $by);
    }

    /**
     * Registration status (registered / verified / cancelled), with history and audit.
     */
    public function changeStatus(int $id, string $status, ?string $note = null, ?int $by = null): bool
    {
        return (new RegistrationStatus($this->registrations))->change($id, 'status', $status, $note, $by);
    }

    /**
     * Committee checked a possible duplicate (D-032): clears the flag, audited with the note.
     */
    public function reviewDuplicate(int $id, string $note): void
    {
        $current = $this->registrations->find($id) ?? throw new InvalidArgumentException('Registration not found: ' . $id);

        $this->registrations->update($id, ['possible_duplicate' => 0]);
        service('audit')->log('duplicate_reviewed', 'registrations', $id, ['possible_duplicate' => (int) $current['possible_duplicate']], ['possible_duplicate' => 0], mb_substr($note, 0, 255));
    }

    /**
     * Replaces the private link (the old one stops working) and returns the new plain token.
     */
    public function renewPrivateLink(int $id): string
    {
        $token = self::newToken();
        $this->registrations->update($id, ['access_token_hash' => hash('sha256', $token)]);
        service('audit')->log('private_link_created', 'registrations', $id, null, null, 'Tautan pribadi baru dibuat');

        return $token;
    }

    /**
     * Random private-link token: 32 bytes, base64url (43 characters).
     */
    public static function newToken(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>
     */
    private function pickWave(int $yearId, string $channel, array $options, DateTimeImmutable $at): array
    {
        if ($channel === 'public') {
            $reason = $this->publicClosedReason($at);

            if ($reason !== null) {
                throw new RegistrationClosed($reason);
            }

            return (new WaveResolver($this->waves))->resolve($yearId, $at);
        }

        if (! empty($options['wave_id'])) {
            $wave = $this->waves->find((int) $options['wave_id']);

            if ($wave === null || (int) $wave['academic_year_id'] !== $yearId) {
                throw new InvalidArgumentException('Wave does not belong to the academic year.');
            }

            return $wave;
        }

        return (new WaveResolver($this->waves))->resolve($yearId, $at) ?? throw new RegistrationClosed('no_wave');
    }

    /**
     * The statements shown for the class, each with whether it was ticked; refuses when a required one
     * is not (D-116).
     *
     * @param list<int|string> $ticked
     *
     * @return list<array<string, mixed>>
     */
    private function checkStatements(int $classTypeId, array $ticked): array
    {
        $ticked  = array_map('intval', $ticked);
        $shown   = model(ClassStatementModel::class, false)->forClass($classTypeId);
        $missing = [];

        foreach ($shown as &$statement) {
            $statement['answer'] = in_array((int) $statement['id'], $ticked, true) ? 1 : 0;

            if ((int) $statement['is_required'] === 1 && $statement['answer'] === 0) {
                $missing[] = (string) $statement['code'];
            }
        }

        if ($missing !== []) {
            throw new StatementsMissing($missing);
        }

        return $shown;
    }

    /**
     * @param list<array<string, mixed>> $statements
     * @param array<string, mixed>       $options
     */
    private function recordConsent(int $registrationId, array $statements, array $options, DateTimeImmutable $at): void
    {
        $model = model(ConsentRecordModel::class, false);

        foreach ($statements as $statement) {
            $model->insert([
                'registration_id' => $registrationId,
                'statement_id'    => (int) $statement['id'],
                'statement_code'  => $statement['code'],
                'text'            => $statement['text'],
                'version'         => (int) $statement['version'],
                'answer'          => $statement['answer'],
                'answered_at'     => $at->format('Y-m-d H:i:s'),
                'ip_address'      => isset($options['ip']) ? mb_substr((string) $options['ip'], 0, 45) : null,
                'user_agent'      => isset($options['user_agent']) ? mb_substr((string) $options['user_agent'], 0, 255) : null,
            ]);
        }
    }

    /**
     * Inserts or updates father, mother and guardian rows; the guardian row is removed when the child
     * has no guardian.
     *
     * @param array<string, mixed> $guardians relation → columns
     */
    private function saveGuardians(int $studentId, array $guardians, bool $hasGuardian): void
    {
        $existing = $this->guardians->forStudent($studentId);
        $fields   = ['name', 'guardian_relation', 'is_alive', 'nik', 'phone', 'email', 'address'];

        foreach (GuardianModel::RELATIONS as $relation) {
            if ($relation === 'guardian' && ! $hasGuardian) {
                if (isset($existing['guardian'])) {
                    $this->guardians->delete((int) $existing['guardian']['id']);
                }

                continue;
            }

            $values = array_intersect_key((array) ($guardians[$relation] ?? []), array_flip($fields));

            if ($values === []) {
                continue;
            }

            if (isset($existing[$relation])) {
                $values = self::changed($existing[$relation], $values);

                if ($values !== []) {
                    $this->guardians->update((int) $existing[$relation]['id'], $values);
                }
            } else {
                $this->insert($this->guardians, $values + ['student_id' => $studentId, 'relation' => $relation]);
            }
        }
    }

    /**
     * @param array<string, mixed> $row
     */
    private function insert(Model $model, array $row): int
    {
        if ($model->insert($row) === false) {
            throw new RuntimeException('Could not be saved: ' . implode(' ', $model->errors()));
        }

        return (int) $model->getInsertID();
    }

    private function assertReason(string $reason): void
    {
        if (trim($reason) === '') {
            throw new InvalidArgumentException(lang('Pendaftaran.reasonRequired'));
        }
    }

    /**
     * Only the values that differ from $current.
     *
     * @param array<string, mixed> $current
     * @param array<string, mixed> $changes
     *
     * @return array<string, mixed>
     */
    private static function changed(array $current, array $changes): array
    {
        return array_filter($changes, static fn ($value, string $key): bool => (string) ($current[$key] ?? '') !== (string) ($value ?? ''), ARRAY_FILTER_USE_BOTH);
    }
}
