<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Submit;

use App\Modules\Berkas\Models\UploadDraft;
use App\Modules\Berkas\Staff\DocumentProgressCalculator;
use App\Modules\Berkas\Uploads\UploadRefused;
use App\Modules\Berkas\Uploads\UploadService;
use App\Modules\Pendaftaran\Access\ApplicantAccessToken;
use App\Modules\Pendaftaran\Availability\AvailabilityResult;
use App\Modules\Pendaftaran\Availability\RegistrationAvailability;
use App\Modules\Pendaftaran\Duplicates\DuplicateDetector;
use App\Modules\Pendaftaran\Enums\ContactPhoneOwner;
use App\Modules\Pendaftaran\Enums\DocumentProgress;
use App\Modules\Pendaftaran\Enums\GuardianRelation;
use App\Modules\Pendaftaran\Enums\OriginSchoolType;
use App\Modules\Pendaftaran\Enums\RegistrationChannel;
use App\Modules\Pendaftaran\Enums\RegistrationMethod;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Form\ApplicantForm;
use App\Modules\Pendaftaran\Models\ConsentRecord;
use App\Modules\Pendaftaran\Models\Guardian;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Models\RegistrationDraft;
use App\Modules\Pendaftaran\Models\RegistrationHistory;
use App\Modules\Pendaftaran\Models\Student;
use App\Modules\Pendaftaran\Numbering\RegistrationNumbersExhausted;
use App\Modules\Pendaftaran\Numbering\RegistrationNumberStrategy;
use App\Modules\Pendaftaran\Quota\ClassQuota;
use App\Modules\Pengaturan\Enums\DocumentKind;
use App\Modules\Pengaturan\Enums\SectionKind;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassStatement;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Referensi\Enums\SchoolLevel;
use App\Modules\Referensi\Models\ReferenceSchool;
use App\Platform\Audit\Contracts\AuditActor;
use App\Platform\Audit\Contracts\AuditActorResolver;
use App\Platform\Security\Turnstile\TurnstileRequirement;
use App\Platform\Security\Turnstile\TurnstileVerifier;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;

/**
 * Sends a draft of the public form (`POST daftar/kirim`, D-241): checks first (robot check, every step, the
 * required uploads, the statements), then one tenant transaction that locks the wave, creates the student, the
 * parents/guardian and the registration with its number, flags a possible duplicate (never blocks, never reveals,
 * D-045), stores the consent records and the first history entry, moves the uploads, works out the document status
 * (D-253) and deletes the draft. When any of it fails the transaction rolls back, so no registration number is used
 * (D-242). The chosen class is locked and refused when its quota is reached (ClassQuota, D-255).
 *
 * The caller forgets the draft in the session after this returns. Audited as a guest (the applicant has no account,
 * D-008). Stateless: built per request (its DraftSession dependency belongs to the request).
 *
 * submitForStaff() sends a draft staff filled in the backup form (R13, D-254): no robot check, required uploads may
 * follow (staff add them in the Berkas queue), the staff rules of RegistrationAvailability::forStaff(), channel
 * `admin`, audited as the staff member, who is also named on the first history row. A full class is not refused for
 * staff: the result says so (`classOverQuota`) for a warning (D-255). Everything else is the same.
 */
final readonly class SubmitRegistration
{
    /** Code of the built-in "my data is correct" tick, asked when the class has no statement of its own. */
    public const string DATA_CORRECT = 'data_benar';

    /** Version of the built-in tick's text (raise it when `PendaftaranKirim.confirm.text` changes meaning). */
    public const int DATA_CORRECT_VERSION = 1;

    /** Answers stored on the student row (the form's keys equal the columns). */
    private const array STUDENT_FIELDS = [
        'full_name', 'gender', 'birth_place', 'birth_date', 'nik', 'nisn', 'kk_number', 'religion', 'address', 'rt',
        'rw', 'village', 'district', 'regency', 'province', 'village_code', 'district_code', 'regency_code',
        'province_code', 'postal_code', 'child_order', 'siblings_count', 'phone', 'achievements',
    ];

    public function __construct(
        private RegistrationAvailability $availability,
        private RegistrationNumberStrategy $numbers,
        private DuplicateDetector $duplicates,
        private UploadService $uploads,
        private ApplicantAccessToken $tokens,
        private TurnstileRequirement $turnstile,
        private TurnstileVerifier $verifier,
        private AuditActorResolver $actors,
        private ClassQuota $classQuota,
        private DocumentProgressCalculator $progress,
    ) {}

    /**
     * @throws SubmitRefused when something must be fixed first, or registration closed; nothing was written
     */
    public function submit(RegistrationDraft $draft, SubmitInput $input): SubmittedRegistration
    {
        return $this->send($draft, $input, null);
    }

    /**
     * A draft staff filled for a family (backup form, D-254). The caller saves the draft (inside its own tenant
     * transaction, so nothing is left when this refuses); `$staff` is the signed-in staff member.
     *
     * @throws SubmitRefused when something must be fixed first, or registration closed for staff; nothing was written
     */
    public function submitForStaff(RegistrationDraft $draft, SubmitInput $input, AuditActor $staff): SubmittedRegistration
    {
        return $this->send($draft, $input, $staff);
    }

    private function send(RegistrationDraft $draft, SubmitInput $input, ?AuditActor $staff): SubmittedRegistration
    {
        if (! $staff instanceof AuditActor) {
            $this->checkTurnstile($input);
        }

        $form = ApplicantForm::forDraft($draft);
        $statementsStep = $form->stepWith(SectionKind::Statements);
        $statements = $form->statements($draft->class_type_id);

        if ($input->statements !== null && $statementsStep !== null) {
            $data = $draft->data ?? [];
            $stored = is_array($data[$statementsStep] ?? null) ? $data[$statementsStep] : [];
            $data[$statementsStep] = [...$stored, ApplicantForm::STATEMENTS => $input->statements];
            $draft->data = $data;
        }

        $this->checkAnswers($form, $draft, uploads: ! $staff instanceof AuditActor);

        $answers = ApplicantForm::answers($draft);
        $ticked = $this->ticked($answers);

        if ($statements === [] && ! $input->confirmed) {
            throw SubmitRefused::with(SubmitRefused::CONSENT, trans('PendaftaranKirim.errors.confirm'));
        }

        try {
            return $this->actors->actingAs(
                $staff ?? AuditActor::guest(),
                fn (): SubmittedRegistration => $this->connection()->transaction(
                    fn (): SubmittedRegistration => $this->create($form, $draft, $answers, $statements, $ticked, $input, $staff),
                ),
            );
        } catch (RegistrationNumbersExhausted $exhausted) {
            throw SubmitRefused::with(SubmitRefused::FORM, $exhausted->closedReason()->message());
        } catch (UploadRefused $refused) {
            throw SubmitRefused::with(SubmitRefused::FORM, $refused->getMessage());
        }
    }

    private function checkTurnstile(SubmitInput $input): void
    {
        if (! $this->turnstile->required()) {
            return;
        }

        if ($input->turnstile === null || $input->turnstile === '') {
            throw SubmitRefused::with(SubmitRefused::TURNSTILE, trans('PendaftaranAturan.turnstile.required'));
        }

        if (! $this->verifier->verify($input->turnstile, $input->ip)) {
            throw SubmitRefused::with(SubmitRefused::TURNSTILE, trans('PendaftaranAturan.turnstile.failed'));
        }
    }

    /**
     * Every step again (D-228) and, unless `$uploads` is off (staff), the uploads the form asks for; errors keyed
     * `answers.<step>.<field>`, unticked statements under `consent`, and a general `form` message naming the first
     * step to fix.
     */
    private function checkAnswers(ApplicantForm $form, RegistrationDraft $draft, bool $uploads): void
    {
        $errors = [];
        $steps = [];

        foreach ($form->problems($draft) as $key => $messages) {
            $root = explode('.', (string) $key)[0];

            if ($root === ApplicantForm::STATEMENTS) {
                $errors[SubmitRefused::CONSENT] = [...$errors[SubmitRefused::CONSENT] ?? [], ...$messages];
                $steps[] = $form->stepWith(SectionKind::Statements);

                continue;
            }

            $step = $this->stepOf($form, $root);
            $errors['answers.'.($step ?? 'form').'.'.$key] = $messages;
            $steps[] = $step;
        }

        $documentsStep = $form->stepWith(SectionKind::Documents);

        foreach ($uploads ? $this->missingUploads($form, $draft) : [] as $type) {
            $errors['answers.'.($documentsStep ?? 'form').'.documents.'.$type->code] = [
                trans('PendaftaranKirim.errors.document', ['name' => ApplicantForm::translated(
                    $draft->locale, $type->name, $type->name_en, $type->name_ar,
                )]),
            ];
            $steps[] = $documentsStep;
        }

        if ($errors === []) {
            return;
        }

        $message = $this->firstStepMessage($form, $draft, $steps);
        $errors = [SubmitRefused::FORM => [$message], ...$errors];

        throw new SubmitRefused($message, $errors);
    }

    /**
     * Upload documents the form asks for now (required, uploaded in the form, not "may follow later") that the draft
     * has no file for.
     *
     * @return list<DocumentType>
     */
    private function missingUploads(ApplicantForm $form, RegistrationDraft $draft): array
    {
        if ($form->stepWith(SectionKind::Documents) === null) {
            return [];
        }

        $uploaded = $this->uploads->draftUploads($draft)
            ->map(static fn (UploadDraft $upload): int => $upload->document_type_id)
            ->all();

        return array_values(array_filter(
            $form->documentTypes($draft->method),
            static fn (DocumentType $type): bool => $type->kind === DocumentKind::Upload
                && $type->in_form && $type->is_required && ! $type->may_follow
                && ! in_array($type->id, $uploaded, true),
        ));
    }

    /**
     * @param  list<string|null>  $steps
     */
    private function firstStepMessage(ApplicantForm $form, RegistrationDraft $draft, array $steps): string
    {
        foreach ($form->toProps($draft->locale, $draft)['steps'] as $step) {
            if (in_array($step['key'], $steps, true) && is_string($step['label'] ?? null)) {
                return trans('PendaftaranKirim.errors.incomplete', ['step' => $step['label']]);
            }
        }

        return trans('PendaftaranKirim.errors.check');
    }

    private function stepOf(ApplicantForm $form, string $key): ?string
    {
        foreach ($form->stepKeys() as $stepKey) {
            foreach ($form->publicFields($stepKey) as $field) {
                if ($field->key === $key || in_array($key, $field->companions(), true)) {
                    return $stepKey;
                }
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $answers
     * @param  list<ClassStatement>  $statements
     * @param  list<string>  $ticked
     */
    private function create(
        ApplicantForm $form,
        RegistrationDraft $draft,
        array $answers,
        array $statements,
        array $ticked,
        SubmitInput $input,
        ?AuditActor $staff,
    ): SubmittedRegistration {
        $locked = RegistrationDraft::query()->whereKey($draft->id)->lockForUpdate()->first();
        $wave = RegistrationWave::query()->find($draft->wave_id);

        if (! $locked instanceof RegistrationDraft) {
            throw SubmitRefused::with(SubmitRefused::FORM, trans('PendaftaranKirim.errors.sent'));
        }

        if (! $wave instanceof RegistrationWave) {
            throw SubmitRefused::with(SubmitRefused::FORM, trans('PendaftaranAturan.closed.no_open_wave'));
        }

        $rules = $staff instanceof AuditActor ? $this->availability->forStaff() : $this->availability;
        $availability = $rules->lockForSubmit($wave);
        $this->assertOpen($availability, $wave);
        $year = $availability->academicYear;
        $class = ClassType::query()->find($draft->class_type_id);

        if (! $year instanceof AcademicYear || ! $class instanceof ClassType || $year->id !== (int) $draft->academic_year_id) {
            throw SubmitRefused::with(SubmitRefused::FORM, trans('PendaftaranAturan.closed.no_open_wave'));
        }

        $classFull = $this->classQuota->lockAndCheck($class, $year);

        if ($classFull && ! $staff instanceof AuditActor) {
            $this->refuseFullClass($form, $draft, $class);
        }

        $duplicate = $this->duplicates->find([
            'nik' => $this->text($answers['nik'] ?? null),
            'nisn' => $this->text($answers['nisn'] ?? null),
            'full_name' => $this->text($answers['full_name'] ?? null),
            'birth_date' => $this->text($answers['birth_date'] ?? null),
        ], $year);

        $student = Student::query()->create(array_intersect_key($answers, array_flip(self::STUDENT_FIELDS)));
        $hasGuardian = ($answers['has_guardian'] ?? false) === true;
        $this->guardians($student, $answers, $hasGuardian);

        $allocation = $this->numbers->allocate($wave, $class);

        $registration = Registration::query()->create([
            'student_id' => $student->id,
            'academic_year_id' => $year->id,
            'registration_number' => $allocation->number,
            'wave_id' => $wave->id,
            'initial_wave_number' => $allocation->waveNumber,
            'class_type_id' => $class->id,
            'initial_class_code' => $allocation->classCode,
            'form_definition_id' => $draft->form_definition_id,
            'method' => $draft->method ?? RegistrationMethod::Mandiri,
            'channel' => $staff instanceof AuditActor ? RegistrationChannel::Admin : RegistrationChannel::Public,
            ...$this->originSchool($answers),
            'graduation_year' => is_int($answers['graduation_year'] ?? null) ? $answers['graduation_year'] : null,
            'has_guardian' => $hasGuardian,
            'contact_phone' => $this->text($answers['contact_phone'] ?? null),
            'contact_phone_owner' => ContactPhoneOwner::tryFrom((string) $this->text($answers['contact_phone_owner'] ?? null))
                ?? ContactPhoneOwner::Other,
            'alt_phone' => $this->text($answers['alt_phone'] ?? null),
            'contact_email' => $this->text($answers['contact_email'] ?? null),
            'custom_fields' => array_intersect_key($answers, array_flip($form->customKeys())),
            'possible_duplicate' => $duplicate->isPossibleDuplicate(),
            // Worked out below; set here so an unchanged status writes no history row.
            'document_status' => DocumentProgress::Incomplete,
            'registered_at' => now(),
        ]);
        $staffId = $staff instanceof AuditActor && is_int($staff->id) ? $staff->id : null;

        $this->consents($registration, $statements, $ticked, $input);

        RegistrationHistory::query()->create([
            'registration_id' => $registration->id,
            'area' => 'status',
            'from_value' => null,
            'to_value' => RegistrationStatus::Registered->value,
            'changed_by' => $staffId,
        ]);

        $this->uploads->promote($locked, $registration);
        $this->progress->refresh($registration, $staffId);
        $token = $this->tokens->issue($registration);
        $locked->delete();

        return new SubmittedRegistration($registration, $token, $duplicate->isPossibleDuplicate(), $classFull);
    }

    /**
     * The chosen class reached its quota (D-255): refused on the class field when the form asks it in a step, and
     * with the general message.
     */
    private function refuseFullClass(ApplicantForm $form, RegistrationDraft $draft, ClassType $class): never
    {
        $message = trans('PendaftaranKirim.errors.classFull', [
            'class' => ApplicantForm::translated($draft->locale, $class->name, $class->name_en, $class->name_ar),
        ]);
        $step = $this->stepOf($form, 'class_type_id');
        $errors = [SubmitRefused::FORM => [$message]];

        if ($step !== null) {
            $errors['answers.'.$step.'.class_type_id'] = [$message];
        }

        throw new SubmitRefused($message, $errors);
    }

    private function assertOpen(AvailabilityResult $availability, RegistrationWave $wave): void
    {
        if ($availability->open && $availability->wave?->id === $wave->id) {
            return;
        }

        $message = $availability->open
            ? trans('PendaftaranKirim.errors.wave')
            : ($availability->message ?? $availability->reason?->message() ?? trans('PendaftaranAturan.closed.no_open_wave'));
        $next = $availability->nextOpeningMessage();

        throw SubmitRefused::with(SubmitRefused::FORM, $next === null ? $message : $message.' '.$next);
    }

    /**
     * Father and mother rows always (empty names allowed: "not known"); a guardian row only when the applicant has
     * one ("Tidak ada wali" otherwise).
     *
     * @param  array<string, mixed>  $answers
     */
    private function guardians(Student $student, array $answers, bool $hasGuardian): void
    {
        $rows = [GuardianRelation::Father->value => 'father', GuardianRelation::Mother->value => 'mother'];

        if ($hasGuardian) {
            $rows[GuardianRelation::Guardian->value] = 'guardian';
        }

        foreach ($rows as $relation => $prefix) {
            Guardian::query()->create([
                'student_id' => $student->id,
                'relation' => $relation,
                'name' => $this->text($answers[$prefix.'_name'] ?? null),
                'guardian_relation' => $relation === GuardianRelation::Guardian->value
                    ? $this->text($answers['guardian_relation'] ?? null)
                    : null,
                'nik' => $this->text($answers[$prefix.'_nik'] ?? null),
                'phone' => $this->text($answers[$prefix.'_phone'] ?? null),
            ]);
        }
    }

    /**
     * The origin school: a list entry (reference id; name, NPSN and kind copied from the list) or a typed name.
     *
     * @param  array<string, mixed>  $answers
     * @return array<string, mixed>
     */
    private function originSchool(array $answers): array
    {
        $referenceId = $answers['origin_school_reference_id'] ?? null;
        $reference = is_int($referenceId) || (is_string($referenceId) && ctype_digit($referenceId))
            ? ReferenceSchool::query()->find((int) $referenceId)
            : null;

        if ($reference instanceof ReferenceSchool) {
            return [
                'origin_school_reference_id' => $reference->id,
                'origin_school_name' => $reference->name,
                'origin_school_npsn' => $reference->npsn,
                'origin_school_type' => match ($reference->level) {
                    SchoolLevel::Sd => OriginSchoolType::Sd,
                    SchoolLevel::Mi => OriginSchoolType::Mi,
                    default => OriginSchoolType::Other,
                },
            ];
        }

        return [
            'origin_school_reference_id' => null,
            'origin_school_name' => $this->text($answers['origin_school_name'] ?? null),
            'origin_school_npsn' => $this->text($answers['origin_school_npsn'] ?? null),
            'origin_school_type' => OriginSchoolType::tryFrom((string) $this->text($answers['origin_school_type'] ?? null)),
        ];
    }

    /**
     * One record per statement of the class (its Indonesian text and version, ticked or not), or the built-in
     * "data benar" tick when the class has none (D-108).
     *
     * @param  list<ClassStatement>  $statements
     * @param  list<string>  $ticked
     */
    private function consents(Registration $registration, array $statements, array $ticked, SubmitInput $input): void
    {
        $now = now();
        $base = [
            'registration_id' => $registration->id,
            'answered_at' => $now,
            'ip_address' => $input->ip,
            'user_agent' => $input->userAgent,
        ];

        if ($statements === []) {
            ConsentRecord::query()->create([
                ...$base,
                'statement_id' => null,
                'statement_code' => self::DATA_CORRECT,
                'text' => trans('PendaftaranKirim.confirm.text', [], 'id'),
                'version' => self::DATA_CORRECT_VERSION,
                'answer' => true,
            ]);

            return;
        }

        foreach ($statements as $statement) {
            ConsentRecord::query()->create([
                ...$base,
                'statement_id' => $statement->id,
                'statement_code' => $statement->code,
                'text' => $statement->text,
                'version' => $statement->version,
                'answer' => in_array($statement->code, $ticked, true),
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $answers
     * @return list<string>
     */
    private function ticked(array $answers): array
    {
        $value = $answers[ApplicantForm::STATEMENTS] ?? [];

        return is_array($value) ? array_values(array_filter($value, is_string(...))) : [];
    }

    private function connection(): Connection
    {
        return DB::connection('tenant');
    }

    private function text(mixed $value): ?string
    {
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
