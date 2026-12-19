<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Staff\Backup;

use App\Models\User;
use App\Modules\Berkas\Staff\DocumentProgressCalculator;
use App\Modules\Berkas\Staff\StaffDocumentActions;
use App\Modules\Pendaftaran\Availability\AvailabilityResult;
use App\Modules\Pendaftaran\Availability\RegistrationAvailability;
use App\Modules\Pendaftaran\Enums\RegistrationMethod;
use App\Modules\Pendaftaran\Form\ApplicantForm;
use App\Modules\Pendaftaran\Form\ClassChoice;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Models\RegistrationDraft;
use App\Modules\Pendaftaran\Submit\SubmitInput;
use App\Modules\Pendaftaran\Submit\SubmitRefused;
use App\Modules\Pendaftaran\Submit\SubmitRegistration;
use App\Modules\Pendaftaran\Submit\SubmittedRegistration;
use App\Modules\Pengaturan\Enums\SectionKind;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Platform\Audit\Contracts\AuditActor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The backup form (formulir cadangan, R13, D-254): staff enter a registration for a family at school. The answers go
 * through the same form, rules and sending as the public form (ApplicantForm, SubmitRegistration): same number
 * sequence, duplicate flag, consent records and access token. The staff rules of RegistrationAvailability apply (the
 * online switch and the online quota do not stop staff); no robot check.
 *
 * Files the family handed over may come along (optional upload step, D-255 R7-7): each is kept exactly as a Berkas tab
 * replacement (StaffDocumentActions::replace: the same checks, storage on the school's disk, history and audit) for a
 * document type the registration needs. Documents without a file stay missing and follow on the Berkas tab.
 *
 * The answers are checked step by step like the public steps and kept in a draft that only lives inside the
 * transaction. The registration and its files are saved in that one transaction: when an answer or a file is refused,
 * nothing is left behind (stored files are deleted on rollback) and no number is used. Errors come back as
 * `answers.<field>`, `files.<document type id>`, `consent` (statements) and `form` (closed, or a general message).
 */
final readonly class AddRegistration
{
    public const string FIELD_CLASS = 'class_type_id';

    public function __construct(
        private RegistrationAvailability $availability,
        private ClassChoice $choice,
        private SubmitRegistration $submit,
        private DocumentProgressCalculator $documents,
        private StaffDocumentActions $files,
    ) {}

    /** Whether staff may add a registration now (the staff rules, D-254). */
    public function availability(): AvailabilityResult
    {
        return $this->availability->forStaff()->check();
    }

    /**
     * @param  array<array-key, mixed>  $answers  every answer of the form, flat (`<field>` => value)
     * @param  list<string>  $statements  codes of the statements the family agreed to
     * @param  array<int, UploadedFile>  $files  files the family handed over, by document type id (needs `$uploader`)
     *
     * @throws ValidationException when an answer must be fixed or registration is closed for staff
     */
    public function handle(
        array $answers,
        ?string $method,
        array $statements,
        bool $confirmed,
        AuditActor $staff,
        ?string $ip = null,
        ?string $userAgent = null,
        array $files = [],
        ?User $uploader = null,
    ): SubmittedRegistration {
        $result = $this->availability();
        $year = $result->academicYear;
        $wave = $result->wave;

        if (! $result->open || ! $year instanceof AcademicYear || ! $wave instanceof RegistrationWave) {
            throw ValidationException::withMessages([SubmitRefused::FORM => $this->closedMessage($result)]);
        }

        $form = ApplicantForm::current();
        // A full class does not stop staff (D-255): SubmitRegistration locks the class row and reports it in
        // `classOverQuota`, and the page shows a warning.
        $class = $this->classOf($answers);
        $draft = new RegistrationDraft([
            'academic_year_id' => $year->id,
            'wave_id' => $wave->id,
            'class_type_id' => $class,
            'form_definition_id' => $form->version?->id,
            'method' => $this->method($method),
            'locale' => 'id',
            'current_step' => $form->stepKeys()[0] ?? null,
        ]);

        $draft->data = $this->checked($form, $draft, $answers, $statements);
        $staffId = is_int($staff->id) ? $staff->id : null;

        try {
            return DB::connection('tenant')->transaction(function () use ($draft, $statements, $confirmed, $staff, $staffId, $ip, $userAgent, $files, $uploader): SubmittedRegistration {
                $draft->forceFill([
                    'token_hash' => RegistrationDraft::hashToken(Str::random(64)),
                    'expires_at' => now()->addHour(),
                ])->save();

                $sent = $this->submit->submitForStaff(
                    $draft,
                    new SubmitInput(statements: $statements, confirmed: $confirmed, ip: $ip, userAgent: $userAgent),
                    $staff,
                );
                $this->documents->refresh($sent->registration, $staffId);

                if ($files !== [] && $uploader instanceof User) {
                    $this->attach($sent->registration, $files, $uploader);
                }

                return $sent;
            });
        } catch (SubmitRefused $refused) {
            throw ValidationException::withMessages($this->rekeyed($refused->errors));
        }
    }

    /**
     * Keeps each handed-over file as the first version of its document, as a Berkas tab upload. Runs inside the
     * saving transaction: a refused file rolls everything back.
     *
     * @param  array<int, UploadedFile>  $files
     *
     * @throws ValidationException
     */
    private function attach(Registration $registration, array $files, User $uploader): void
    {
        $needed = $this->documents->applicableTypes($registration)->keyBy('id');

        foreach ($files as $typeId => $file) {
            $type = $needed->get($typeId);

            if (! $type instanceof DocumentType) {
                $this->refuseFile($typeId, trans('PendaftaranStafCadangan.errors.notNeeded'));
            }

            try {
                $this->files->replace($registration, $type, $file, $uploader);
            } catch (ValidationException $refused) {
                $this->refuseFile($typeId, $this->firstMessage($refused));
            }
        }
    }

    /** The first message of a refused upload, re-keyed to its file by refuseFile(). */
    private function firstMessage(ValidationException $refused): string
    {
        foreach ($refused->validator->errors()->all() as $message) {
            return $message;
        }

        return trans('PendaftaranStafCadangan.errors.file');
    }

    /**
     * @throws ValidationException
     */
    private function refuseFile(int $typeId, string $message): never
    {
        throw ValidationException::withMessages([
            SubmitRefused::FORM => [trans('PendaftaranStafCadangan.errors.files')],
            'files.'.$typeId => [$message],
        ]);
    }

    /**
     * The answers per step, each step checked against the others as the public steps are (D-228).
     *
     * @param  array<array-key, mixed>  $answers
     * @param  list<string>  $statements
     * @return array<string, array<string, mixed>>
     *
     * @throws ValidationException
     */
    private function checked(ApplicantForm $form, RegistrationDraft $draft, array $answers, array $statements): array
    {
        $statementsStep = $form->stepWith(SectionKind::Statements);
        $data = [];

        foreach ($form->stepKeys() as $step) {
            $input = $step === $statementsStep ? [...$answers, ApplicantForm::STATEMENTS => $statements] : $answers;
            $data[$step] = $form->normalise($step, $input);
        }

        $draft->data = $data;
        $errors = [];

        foreach ($form->stepKeys() as $step) {
            $result = $form->check($step, $draft, $data[$step]);
            $data[$step] = $result['values'];

            foreach ($result['errors'] as $key => $messages) {
                $root = explode('.', (string) $key)[0];
                $target = $root === ApplicantForm::STATEMENTS ? SubmitRefused::CONSENT : 'answers.'.$key;
                $errors[$target] = [...$errors[$target] ?? [], ...$messages];
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages([
                SubmitRefused::FORM => [trans('PendaftaranStafCadangan.errors.check')],
                ...$errors,
            ]);
        }

        return $data;
    }

    /**
     * SubmitRegistration's keys (`answers.<step>.<field>`) as the page uses them (`answers.<field>`).
     *
     * @param  array<string, list<string>>  $errors
     * @return array<string, list<string>>
     */
    private function rekeyed(array $errors): array
    {
        $out = [];

        foreach ($errors as $key => $messages) {
            $parts = explode('.', $key, 3);
            $target = $parts[0] === 'answers' && count($parts) === 3 ? 'answers.'.$parts[2] : $key;
            $out[$target] = [...$out[$target] ?? [], ...$messages];
        }

        return $out;
    }

    /** @param  array<array-key, mixed>  $answers */
    private function classOf(array $answers): ?int
    {
        $value = $answers[self::FIELD_CLASS] ?? null;
        $id = is_numeric($value) ? (int) $value : null;

        foreach ($this->choice->classes() as $class) {
            if ($class->id === $id) {
                return $id;
            }
        }

        return null;
    }

    private function method(?string $method): RegistrationMethod
    {
        if (! $this->choice->asksMethod()) {
            return RegistrationMethod::Mandiri;
        }

        return RegistrationMethod::tryFrom((string) $method) ?? RegistrationMethod::Dibantu;
    }

    private function closedMessage(AvailabilityResult $result): string
    {
        $message = $result->message ?? trans('PendaftaranStafCadangan.closed.title');
        $next = $result->nextOpeningMessage();

        return $next === null ? $message : $message.' '.$next;
    }
}
