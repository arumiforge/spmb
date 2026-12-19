<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Modules\Pendaftaran\Models\RegistrationDraft;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use Illuminate\Support\Facades\Date;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Applicants;
use Tests\Support\SignInSession;

require_once __DIR__.'/../Form/Support.php';

/**
 * Drafts API of the public form (D-241): start after the class choice, autosave and step saves, resume within the
 * session minutes, 409 once the time ran out, delete.
 */
beforeEach(function (): void {
    SignInSession::boot($this);
});

function draftSchool(string $preset = 'demo'): int
{
    formSchool('a', $preset);

    if ($preset === 'demo') {
        test()->travelTo(Date::parse('2027-01-10 03:00', 'UTC'));
    } else {
        formOpenWave();
    }

    $class = (int) ClassType::query()->ordered()->value('id');
    School::forgetCurrent();

    return $class;
}

it('starts a draft for the chosen class and method in the open wave', function (string $preset): void {
    $class = draftSchool($preset);

    $response = formSend('POST', 'http://a.test/daftar/draf', ['class_type_id' => $class, 'method' => 'dibantu', 'locale' => 'en'])
        ->assertCreated()
        ->assertJsonPath('draft.step', 'student')
        ->assertJsonPath('draft.method', 'dibantu')
        ->assertJsonPath('draft.locale', 'en')
        ->assertJsonPath('draft.answers.choices.class_type_id', $class)
        ->assertJsonPath('form.steps.0.key', 'student');

    expect($response->getCookie((string) config('session.cookie')))->not->toBeNull()
        ->and($response->json('draft.minutes'))->toBe(30)
        ->and(school('a')->execute(static fn () => RegistrationDraft::query()->count()))->toBe(1);
})->with(['umum', 'demo']);

it('refuses a class that is not offered, a missing method and a closed registration', function (): void {
    $class = draftSchool();

    formSend('POST', 'http://a.test/daftar/draf', ['class_type_id' => 9999])
        ->assertUnprocessable()
        ->assertJsonPath('errors.class_type_id.0', 'Pilih kelas yang ingin dituju.')
        ->assertJsonPath('errors.method.0', 'Pilih siapa yang mengisi formulir ini.');

    $this->travelTo(Date::parse('2026-12-01 03:00', 'UTC'));

    formSend('POST', 'http://a.test/daftar/draf', ['class_type_id' => $class, 'method' => 'mandiri'])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Saat ini belum ada gelombang pendaftaran yang dibuka.')
        ->assertJsonPath('errors.class_type_id.0', 'Saat ini belum ada gelombang pendaftaran yang dibuka.')
        ->assertJsonPath('availability.open', false);
});

it('refuses a class whose quota is reached (D-255)', function (): void {
    $class = draftSchool();
    school('a')->execute(static function () use ($class): void {
        $type = ClassType::query()->findOrFail($class);
        $type->update(['quota' => 1]);
        $wave = RegistrationWave::query()->ordered()->firstOrFail();
        Applicants::registration(['nik' => null, 'nisn' => null], [], $wave, $type);
    });
    School::forgetCurrent();

    formSend('POST', 'http://a.test/daftar/draf', ['class_type_id' => $class, 'method' => 'mandiri'])
        ->assertUnprocessable()
        ->assertJsonPath('errors.class_type_id.0', 'Maaf, kelas ini sudah penuh. Silakan pilih kelas lain.');

    expect(school('a')->execute(static fn () => RegistrationDraft::query()->count()))->toBe(0);
});

it('starts as self-registered when the method question is off', function (): void {
    $class = draftSchool();
    schoolSetting('a', 'registration.method_question', false);
    School::forgetCurrent();

    formSend('POST', 'http://a.test/daftar/draf', ['class_type_id' => $class])
        ->assertCreated()
        ->assertJsonPath('draft.method', 'mandiri');
});

it('autosaves what is valid and checks the whole step on a normal save', function (): void {
    $class = draftSchool();
    formSend('POST', 'http://a.test/daftar/draf', ['class_type_id' => $class, 'method' => 'mandiri'])->assertCreated();

    formSend('PUT', 'http://a.test/daftar/draf/langkah/student', ['autosave' => true, 'answers' => ['full_name' => ' Siti ', 'nisn' => '12']])
        ->assertOk()
        ->assertJsonPath('draft.answers.student.full_name', 'Siti')
        ->assertJsonPath('draft.step', 'student')
        ->assertJsonPath('errors.nisn.0', 'NISN harus 10 angka.');

    formSend('PUT', 'http://a.test/daftar/draf/langkah/student', ['answers' => ['full_name' => 'Siti']])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Ada isian yang perlu diperiksa lagi.')
        ->assertJsonPath('errors.birth_place.0', 'Tempat lahir belum diisi.');

    formSend('PUT', 'http://a.test/daftar/draf/langkah/student', ['answers' => [...formStudentAnswers(), 'nik' => '3301 0101 0101 0001']])
        ->assertOk()
        ->assertJsonPath('draft.step', 'parents')
        ->assertJsonPath('draft.answers.student.nik', '3301010101010001')
        ->assertJsonPath('errors', []);

    formSend('PUT', 'http://a.test/daftar/draf/langkah/unknown', ['answers' => []])->assertNotFound();

    $data = school('a')->execute(static fn () => RegistrationDraft::query()->sole()->data);

    expect($data['student']['full_name'])->toBe('Ahmad Fauzi');
});

it('resumes within the session minutes and answers 409 after they ran out', function (): void {
    $class = draftSchool();
    formSend('POST', 'http://a.test/daftar/draf', ['class_type_id' => $class, 'method' => 'mandiri'])->assertCreated();

    $this->travel(20)->minutes();
    formSend('PUT', 'http://a.test/daftar/draf/langkah/student', ['autosave' => true, 'answers' => ['full_name' => 'Siti']])->assertOk();
    $this->travel(25)->minutes();

    formSend('GET', 'http://a.test/daftar/draf')->assertOk()->assertJsonPath('draft.answers.student.full_name', 'Siti');

    formSend('GET', 'http://a.test/daftar', json: false)->assertOk()->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Pendaftaran/Formulir')
        ->where('draft.answers.student.full_name', 'Siti')
        ->where('draftExpired', false)
        ->where('sessionMinutes', 30)
        ->has('form.steps', 5));

    $this->travel(31)->minutes();

    formSend('GET', 'http://a.test/daftar/draf')->assertConflict()
        ->assertJsonPath('message', 'Waktu pengisian sudah habis karena terlalu lama tidak ada kegiatan. Silakan mulai lagi dari awal.');
    formSend('PUT', 'http://a.test/daftar/draf/langkah/student', ['answers' => []])->assertConflict();
    formSend('GET', 'http://a.test/daftar', json: false)->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
        ->where('draft', null)
        ->where('form', null)
        ->where('draftExpired', true));
});

it('uses the school\'s session minutes', function (): void {
    $class = draftSchool();
    schoolSetting('a', 'registration.applicant_session_minutes', 10);
    School::forgetCurrent();

    formSend('POST', 'http://a.test/daftar/draf', ['class_type_id' => $class, 'method' => 'mandiri'])->assertJsonPath('draft.minutes', 10);
    $this->travel(11)->minutes();
    formSend('GET', 'http://a.test/daftar/draf')->assertConflict();
});

it('deletes the draft to start over', function (): void {
    $class = draftSchool();

    formSend('GET', 'http://a.test/daftar/draf')->assertNotFound()->assertJsonPath('message', 'Belum ada formulir yang sedang diisi. Silakan mulai dari awal.');
    formSend('POST', 'http://a.test/daftar/draf', ['class_type_id' => $class, 'method' => 'mandiri'])->assertCreated();
    formSend('DELETE', 'http://a.test/daftar/draf')->assertOk()->assertJsonPath('message', 'Formulir sudah dihapus.');

    formSend('GET', 'http://a.test/daftar/draf')->assertNotFound();

    expect(school('a')->execute(static fn () => RegistrationDraft::query()->count()))->toBe(0);

    School::forgetCurrent();
    formSend('DELETE', 'http://a.test/daftar/draf')->assertNotFound();
});

it('shows the class choice on the form page in each language', function (string $path, string $name): void {
    draftSchool();
    schoolSetting('a', 'school.languages', ['id', 'en', 'ar']);
    School::forgetCurrent();

    formSend('GET', 'http://a.test/'.$path, json: false)->assertOk()->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Pendaftaran/Formulir')
        ->where('classChoice.open', true)
        ->where('classChoice.classes.0.name', $name)
        ->where('draft', null)
        ->where('form', null));
})->with([
    ['daftar', 'Kelas Reguler'],
    ['en/daftar', 'Regular class'],
]);
