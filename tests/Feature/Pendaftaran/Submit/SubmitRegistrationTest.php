<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Models\User;
use App\Modules\Berkas\Models\StudentDocument;
use App\Modules\Berkas\Models\UploadDraft;
use App\Modules\Berkas\Uploads\UploadService;
use App\Modules\Pendaftaran\Enums\DocumentProgress;
use App\Modules\Pendaftaran\Enums\GuardianRelation;
use App\Modules\Pendaftaran\Enums\RegistrationChannel;
use App\Modules\Pendaftaran\Models\ConsentRecord;
use App\Modules\Pendaftaran\Models\Guardian;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Models\RegistrationDraft;
use App\Modules\Pendaftaran\Models\RegistrationHistory;
use App\Modules\Pendaftaran\Models\Student;
use App\Modules\Pendaftaran\Submit\SubmitInput;
use App\Modules\Pendaftaran\Submit\SubmitRefused;
use App\Modules\Pendaftaran\Submit\SubmitRegistration;
use App\Modules\Pendaftaran\Submit\SubmittedRegistration;
use App\Modules\Pengaturan\Models\ClassStatement;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Platform\Audit\Contracts\AuditActor;
use App\Platform\Audit\Models\AuditLog;
use App\Platform\Settings\Contracts\PlatformSettings;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Applicants;
use Tests\Support\SignInSession;
use Tests\Support\StaffAccounts;

require_once __DIR__.'/Support.php';

/**
 * Sending the public form (`POST daftar/kirim`, D-241) and the finish page: one transaction that uses a number only
 * when everything is stored, the consent records, the neutral duplicate flag, the robot check, the closed wave and
 * the one-time finish page with the private link.
 */
beforeEach(function (): void {
    SignInSession::boot($this);
});

it('stores the registration with its number, family, consents, history, documents and audit', function (string $preset, string $prefix): void {
    $class = kirimSchool($preset);
    $draft = kirimDraft($class);

    $response = kirim()->assertCreated()
        ->assertJsonPath('message', 'Pendaftaran berhasil dikirim.')
        ->assertJsonPath('redirect', 'http://a.test/daftar/selesai');

    expect($response->json())->not->toHaveKey('errors');

    school('a');
    $registration = Registration::query()->sole();
    $student = Student::query()->sole();

    expect($registration->registration_number)->toMatch('/^'.$prefix.'-\d{4}-0001$/')
        ->and($registration->channel)->toBe(RegistrationChannel::Public)
        ->and($registration->class_type_id)->toBe($class)
        ->and($registration->wave_id)->toBe($draft->wave_id)
        ->and($registration->form_definition_id)->toBe($draft->form_definition_id)
        ->and($registration->contact_phone_owner->value)->toBe('mother')
        ->and($registration->origin_school_name)->toBe('SD Contoh 1')
        ->and($registration->possible_duplicate)->toBeFalse()
        ->and($registration->access_token_hash)->not->toBeNull()
        ->and($student->full_name)->toBe('Ahmad Fauzi')
        ->and($student->nik)->toBe('3301010101140001')
        ->and(DB::connection('tenant')->table('students')->value('nik'))->not->toContain('3301010101140001')
        ->and($student->nik_bidx)->not->toBeNull();

    expect(Guardian::query()->orderBy('id')->pluck('relation')->map->value->all())->toBe(['father', 'mother'])
        ->and(Guardian::query()->where('relation', GuardianRelation::Father)->sole()->name)->toBe('Fauzan');

    $consent = ConsentRecord::query()->sole();
    $statement = ClassStatement::query()->where('code', 'data_benar')->sole();
    expect($consent->statement_code)->toBe('data_benar')
        ->and($consent->text)->toBe($statement->text)
        ->and($consent->version)->toBe($statement->version)
        ->and($consent->answer)->toBeTrue()
        ->and($consent->ip_address)->not->toBeNull();

    // Every required document came along, so the document status already waits for a check (D-253).
    $history = RegistrationHistory::query()->orderBy('id')->get()
        ->map(static fn (RegistrationHistory $row): array => [$row->area, $row->from_value, $row->to_value, $row->changed_by])
        ->all();

    expect($history)->toBe([
        ['status', null, 'registered', null],
        ['document_status', 'incomplete', 'pending', null],
    ])
        ->and($registration->document_status)->toBe(DocumentProgress::Pending)
        ->and(StudentDocument::query()->where('registration_id', $registration->id)->count())->toBeGreaterThanOrEqual(2)
        ->and(UploadDraft::query()->count())->toBe(0)
        ->and(RegistrationDraft::query()->count())->toBe(0);

    foreach ([$student, $registration] as $model) {
        expect(AuditLog::query()
            ->where('auditable_type', $model->getMorphClass())
            ->where('auditable_id', (string) $model->id)
            ->where('event', 'created')
            ->where('actor_type', 'guest')
            ->exists())->toBeTrue();
    }

    // The next one counts on.
    kirimDraft($class, kirimAnswers($class, '3301010101140099'));
    kirim()->assertCreated();
    school('a');
    expect(Registration::query()->orderByDesc('id')->value('registration_number'))->toMatch('/^'.$prefix.'-\d{4}-0002$/');
})->with([['umum', 'PMB'], ['demo', 'DEMO']]);

it('shows the finish page once with the number and the private link, then "already sent"', function (): void {
    $class = kirimSchool();
    kirimDraft($class);
    kirim()->assertCreated();

    $first = formSend('GET', 'http://a.test/daftar/selesai', json: false)->assertOk();
    $first->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Pendaftaran/Selesai')
        ->where('registration.name', 'Ahmad Fauzi')
        ->where('registration.number', fn (string $number): bool => str_starts_with($number, 'DEMO-'))
        ->where('accessLink', fn (string $link): bool => str_starts_with($link, 'http://a.test/tautan/'))
        ->where('duplicateHint', null)
        ->has('nextSteps', fn (AssertableInertia $steps): AssertableInertia => $steps->each(fn (AssertableInertia $step): AssertableInertia => $step->hasAll(['key', 'title', 'text']))));

    // The token in the link finds the registration (R12 serves the page).
    $token = basename((string) $first->viewData('page')['props']['accessLink']);
    school('a');
    expect(Registration::query()->sole()->access_token_hash)->toBe(hash('sha256', $token));

    formSend('GET', 'http://a.test/daftar/selesai', json: false)->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Pendaftaran/Selesai')
            ->where('registration', null)
            ->where('accessLink', null)
            ->where('title', 'Pendaftaran sudah terkirim'));

    // Sending again answers "already sent" without a second registration.
    kirim()->assertConflict()->assertJsonPath('message', 'Pendaftaran ini sudah terkirim. Anda tidak perlu mengirim lagi.');
    school('a');
    expect(Registration::query()->count())->toBe(1);
});

it('reads the finish page in English and Arabic', function (): void {
    $class = kirimSchool();
    kirimDraft($class);
    kirim()->assertCreated();

    formSend('GET', 'http://a.test/ar/daftar/selesai', json: false)->assertOk()
        ->assertSeeHtml('dir="rtl"')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('title', 'تم إرسال التسجيل')
            ->where('accessLink', fn (string $link): bool => str_starts_with($link, 'http://a.test/ar/tautan/'))
            ->where('t.PendaftaranKirim.page.number', 'رقم التسجيل'));

    formSend('GET', 'http://a.test/en/daftar/selesai', json: false)->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('title', 'Registration already sent'));
});

it('sends a visitor without a submit to the form', function (): void {
    kirimSchool();

    formSend('GET', 'http://a.test/daftar/selesai', json: false)->assertRedirect('http://a.test/daftar');
});

it('uses no number when storing fails after the number was taken', function (): void {
    $class = kirimSchool();
    $draft = kirimDraft($class);

    school('a')->execute(static function () use ($draft): void {
        $upload = UploadDraft::query()->where('registration_draft_id', $draft->id)->firstOrFail();
        resolve(UploadService::class)->disk()->delete($upload->file_path);
    });

    kirim()->assertUnprocessable()->assertJsonStructure(['message', 'errors' => ['form']]);

    school('a');
    expect(Registration::query()->count())->toBe(0)
        ->and(Student::query()->count())->toBe(0)
        ->and(ConsentRecord::query()->count())->toBe(0)
        ->and(DB::connection('tenant')->table('registration_counters')->max('last_number') ?? 0)->toBe(0)
        ->and(RegistrationDraft::query()->count())->toBe(1);

    // The applicant uploads it again; the number is the first one.
    school('a')->execute(static function () use ($draft): void {
        $upload = UploadDraft::query()->where('registration_draft_id', $draft->id)->with('documentType')->firstOrFail();
        kirimUpload($draft, $upload->documentType);
    });

    kirim()->assertCreated();
    school('a');
    expect(Registration::query()->sole()->registration_number)->toEndWith('-0001');
});

it('flags a possible duplicate without blocking or revealing the other registration', function (): void {
    $class = kirimSchool();
    kirimDraft($class);
    kirim()->assertCreated();

    kirimDraft($class, kirimAnswers($class));
    $response = kirim()->assertCreated();

    expect(json_encode($response->json()))->not->toContain('-0001');

    school('a');
    expect(Registration::query()->orderBy('id')->pluck('possible_duplicate')->all())->toBe([false, true]);

    formSend('GET', 'http://a.test/daftar/selesai', json: false)
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('registration.number', fn (string $number): bool => str_ends_with($number, '-0002'))
            ->where('duplicateHint', trans('PendaftaranAturan.duplicate.hint')));
});

it('refuses when the wave closed or is full, using no number', function (): void {
    $class = kirimSchool();
    kirimDraft($class);
    $this->travelTo(Date::parse('2027-03-15 03:00', 'UTC'));
    school('a')->execute(static fn () => RegistrationDraft::query()->update(['expires_at' => now()->addHour()]));

    kirim()->assertUnprocessable()->assertJsonStructure(['errors' => ['form']]);

    $this->travelTo(Date::parse('2027-01-10 03:00', 'UTC'));
    school('a')->execute(static fn () => RegistrationWave::query()->update(['quota' => 0, 'quota_mode' => 'close']));

    kirim()->assertUnprocessable()->assertJsonStructure(['errors' => ['form']]);

    school('a');
    expect(Registration::query()->count())->toBe(0)
        ->and(RegistrationDraft::query()->count())->toBe(1);
});

it('refuses a class whose quota was reached meanwhile, but lets staff go over it with a warning (D-255)', function (): void {
    $class = kirimSchool();
    $draft = kirimDraft($class);
    school('a')->execute(static function () use ($class): void {
        $type = ClassType::query()->findOrFail($class);
        $type->update(['quota' => 1]);
        Applicants::registration(['nik' => null, 'nisn' => null], [], RegistrationWave::query()->ordered()->firstOrFail(), $type);
    });
    $name = school('a')->execute(static fn (): string => (string) ClassType::query()->findOrFail($class)->name);
    School::forgetCurrent();

    kirim()->assertUnprocessable()
        ->assertJsonPath('errors.form.0', trans('PendaftaranKirim.errors.classFull', ['class' => $name]));

    expect(school('a')->execute(static fn (): int => Registration::query()->count()))->toBe(1);

    $sent = school('a')->execute(static function () use ($draft): SubmittedRegistration {
        $staff = StaffAccounts::make(SchoolRole::Panitia);

        return resolve(SubmitRegistration::class)->submitForStaff(
            $draft->fresh() ?? $draft,
            new SubmitInput(statements: ['data_benar'], ip: '127.0.0.1'),
            AuditActor::user($staff->id, $staff->name),
        );
    });

    expect($sent->classOverQuota)->toBeTrue()
        ->and(school('a')->execute(static fn (): int => Registration::query()->count()))->toBe(2);
});

it('asks for the robot check when it is on', function (): void {
    $class = kirimSchool();
    resolve(PlatformSettings::class)->set('platform.turnstile.site_key', 'situs');
    resolve(PlatformSettings::class)->set('platform.turnstile.secret_key', 'rahasia');
    schoolSetting('a', 'registration.turnstile', true);
    kirimDraft($class);

    kirim()->assertUnprocessable()
        ->assertJsonPath('errors.turnstile.0', trans('PendaftaranAturan.turnstile.required'));
    kirim(['turnstile' => 'fail'])->assertUnprocessable()
        ->assertJsonPath('errors.turnstile.0', trans('PendaftaranAturan.turnstile.failed'));
    kirim(['turnstile' => 'ok'])->assertCreated();
});

it('asks for the ticked statements', function (): void {
    $class = kirimSchool();
    kirimDraft($class);

    kirim(['statements' => []])->assertUnprocessable()
        ->assertJsonStructure(['errors' => ['form', 'consent']])
        ->assertJsonPath('errors.consent.0', trans('Pendaftaran.validation.statements'));

    school('a');
    expect(Registration::query()->count())->toBe(0);
});

it('asks for the built-in "data benar" tick when the class has no statement, and records it', function (): void {
    $class = kirimSchool();
    school('a')->execute(static fn () => ClassStatement::query()->update(['is_active' => false]));
    kirimDraft($class);

    kirim(['statements' => null])->assertUnprocessable()
        ->assertJsonPath('errors.consent.0', 'Centang pernyataan bahwa data yang Anda isi sudah benar.');
    kirim(['statements' => null, 'confirm' => true])->assertCreated();

    school('a');
    $consent = ConsentRecord::query()->sole();
    expect($consent->statement_code)->toBe(SubmitRegistration::DATA_CORRECT)
        ->and($consent->statement_id)->toBeNull()
        ->and($consent->text)->toBe('Saya menyatakan bahwa data yang saya isikan benar.')
        ->and($consent->version)->toBe(SubmitRegistration::DATA_CORRECT_VERSION);
});

it('names the first step to complete and keys errors by step and field', function (): void {
    $class = kirimSchool();
    $answers = kirimAnswers($class);
    unset($answers['student']['full_name'], $answers['parents']['contact_phone']);
    kirimDraft($class, $answers, uploads: false);

    kirim()->assertUnprocessable()
        ->assertJsonPath('message', 'Ada yang perlu dilengkapi di langkah "Data calon murid".')
        ->assertJsonPath('errors.form.0', 'Ada yang perlu dilengkapi di langkah "Data calon murid".')
        ->assertJsonStructure(['errors' => ['answers.student.full_name', 'answers.parents.contact_phone', 'answers.choices.documents.foto']]);
});

it('stores the guardian row when the applicant has one', function (): void {
    $class = kirimSchool('umum');
    $answers = kirimAnswers($class);
    $answers['parents'] = [...$answers['parents'], 'has_guardian' => true, 'guardian_name' => 'Paman Rahmat', 'guardian_relation' => 'Paman', 'contact_phone_owner' => 'guardian'];
    kirimDraft($class, $answers);

    kirim()->assertCreated();

    school('a');
    $guardian = Guardian::query()->where('relation', GuardianRelation::Guardian)->sole();
    expect($guardian->name)->toBe('Paman Rahmat')
        ->and($guardian->guardian_relation)->toBe('Paman')
        ->and(Registration::query()->sole()->has_guardian)->toBeTrue();
});

it('answers 409 without a draft or after the time ran out', function (): void {
    $class = kirimSchool();

    kirim()->assertConflict()->assertJsonPath('message', trans('PendaftaranKirim.errors.none'));

    kirimDraft($class);
    $this->travel(31)->minutes();

    kirim()->assertConflict()->assertJsonPath('message', trans('PendaftaranKirim.errors.expired'));
});

it('redirects a plain form post to the finish page', function (): void {
    $class = kirimSchool();
    kirimDraft($class);
    School::forgetCurrent();

    test()->post('http://a.test/daftar/kirim', ['statements' => ['data_benar']])->assertRedirect('http://a.test/daftar/selesai');
});

it('allows five sends a minute per visitor', function (): void {
    kirimSchool();

    foreach (range(1, 5) as $ignored) {
        kirim()->assertConflict();
    }

    kirim()->assertTooManyRequests();
});

it('sends a staff draft without the robot check or uploads, on the staff channel and audited as the staff member', function (string $preset): void {
    $class = kirimSchool($preset);
    resolve(PlatformSettings::class)->set('platform.turnstile.site_key', 'situs');
    resolve(PlatformSettings::class)->set('platform.turnstile.secret_key', 'rahasia');
    schoolSetting('a', 'registration.turnstile', true);
    $draft = kirimDraft($class, uploads: false);
    schoolSetting('a', 'registration.online_open', false);

    $sent = school('a')->execute(static function () use ($draft): SubmittedRegistration {
        $staff = StaffAccounts::make(SchoolRole::Panitia);

        return resolve(SubmitRegistration::class)->submitForStaff(
            $draft,
            new SubmitInput(statements: ['data_benar'], ip: '127.0.0.1'),
            AuditActor::user($staff->id, $staff->name),
        );
    });

    school('a');
    $registration = Registration::query()->sole();
    $staff = User::query()->sole();

    expect($sent->registration->is($registration))->toBeTrue()
        ->and($registration->channel)->toBe(RegistrationChannel::Admin)
        ->and($registration->registration_number)->toEndWith('-0001')
        ->and(RegistrationHistory::query()->sole()->changed_by)->toBe($staff->id)
        ->and(ConsentRecord::query()->sole()->statement_code)->toBe('data_benar')
        ->and(RegistrationDraft::query()->count())->toBe(0)
        ->and(AuditLog::query()
            ->where('auditable_type', $registration->getMorphClass())
            ->where('event', 'created')
            ->where('actor_type', 'user')
            ->where('actor_id', (string) $staff->id)
            ->exists())->toBeTrue();
})->with(['umum', 'demo']);

it('still asks staff for the answers and the ticked statements', function (): void {
    $class = kirimSchool();
    $answers = kirimAnswers($class);
    unset($answers['student']['full_name']);
    $draft = kirimDraft($class, $answers, uploads: false);

    $refused = school('a')->execute(static function () use ($draft): ?SubmitRefused {
        $staff = AuditActor::user(StaffAccounts::make(SchoolRole::Panitia)->id);

        try {
            resolve(SubmitRegistration::class)->submitForStaff($draft, new SubmitInput(statements: []), $staff);
        } catch (SubmitRefused $refused) {
            return $refused;
        }

        return null;
    });

    expect($refused)->toBeInstanceOf(SubmitRefused::class)
        ->and(array_keys($refused?->errors ?? []))->toContain('answers.student.full_name', 'consent');

    school('a');
    expect(Registration::query()->count())->toBe(0);
});
