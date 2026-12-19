<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Models\User;
use App\Modules\Pendaftaran\Enums\RegistrationChannel;
use App\Modules\Pendaftaran\Enums\RegistrationMethod;
use App\Modules\Pendaftaran\Models\ConsentRecord;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Models\RegistrationDraft;
use App\Modules\Pendaftaran\Models\RegistrationHistory;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassStatement;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Platform\Audit\Models\AuditLog;
use App\Platform\Settings\Contracts\PlatformSettings;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\SignInSession;
use Tests\Support\StaffAccounts;

require_once __DIR__.'/../../Submit/Support.php';

/**
 * The backup form (`/admin/pendaftar/tambah`, R13, D-254): staff enter a registration for a family with the public
 * form's fields and rules. The online switch and the online quota do not stop staff; every other closing rule does.
 * The registration gets the next number of the same sequence, channel `admin`, and is audited as the staff member.
 */
beforeEach(function (): void {
    SignInSession::boot($this);
});

/**
 * The answers of kirimAnswers() flat, as the page sends them.
 *
 * @return array<string, mixed>
 */
function tambahAnswers(int $class, string $nik = '3301010101140001'): array
{
    $flat = [];

    foreach (kirimAnswers($class, $nik) as $step) {
        $flat = [...$flat, ...$step];
    }

    unset($flat['statements']);

    return $flat;
}

/**
 * @param  array<string, mixed>  $data
 */
function tambah(User $staff, array $data): TestResponse
{
    return test()->actingAs($staff, 'web')->postJson('http://a.test/admin/pendaftar/tambah', $data);
}

function tambahStaff(SchoolRole $role = SchoolRole::Panitia): User
{
    school('a');
    $staff = StaffAccounts::make($role);
    School::forgetCurrent();

    return $staff;
}

it('saves a registration for the family and opens its page with the number', function (string $preset, string $prefix): void {
    $class = kirimSchool($preset);
    $staff = tambahStaff();

    $response = tambah($staff, ['answers' => tambahAnswers($class), 'statements' => ['data_benar'], 'method' => 'dibantu']);

    school('a');
    $registration = Registration::query()->with('student')->sole();
    $response->assertRedirect('http://a.test/admin/pendaftar/'.$registration->id);
    expect(StaffAccounts::flash($response)['success'] ?? null)->toBe('Pendaftaran '.$registration->registration_number.' tersimpan.');

    expect($registration->registration_number)->toMatch('/^'.$prefix.'-\d{4}-0001$/')
        ->and($registration->channel)->toBe(RegistrationChannel::Admin)
        ->and($registration->class_type_id)->toBe($class)
        ->and($registration->student->full_name)->toBe('Ahmad Fauzi')
        ->and($registration->access_token_hash)->not->toBeNull()
        ->and($registration->document_status)->not->toBeNull()
        ->and(RegistrationHistory::query()->where('area', 'status')->sole()->changed_by)->toBe($staff->id)
        ->and(ConsentRecord::query()->sole()->statement_code)->toBe('data_benar')
        ->and(RegistrationDraft::query()->count())->toBe(0);

    expect(AuditLog::query()
        ->where('auditable_type', $registration->getMorphClass())
        ->where('auditable_id', (string) $registration->id)
        ->where('event', 'created')
        ->where('actor_type', 'user')
        ->where('actor_id', (string) $staff->id)
        ->exists())->toBeTrue();

    // A public registration takes the next number of the same sequence.
    kirimDraft($class, kirimAnswers($class, '3301010101140099'));
    kirim()->assertCreated();
    school('a');
    expect(Registration::query()->where('channel', RegistrationChannel::Public)->sole()->registration_number)
        ->toMatch('/^'.$prefix.'-\d{4}-0002$/');
})->with([['umum', 'PMB'], ['demo', 'DEMO']]);

it('shows the form fields without interview data, and the wave', function (string $preset): void {
    kirimSchool($preset);
    $staff = tambahStaff();

    $response = $this->actingAs($staff, 'web')->get('http://a.test/admin/pendaftar/tambah')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Pendaftaran/Staf/Pendaftar/Tambah', false)
            ->where('title', 'Tambah pendaftar')
            ->where('breadcrumbs.0.label', 'Data Pendaftar')
            ->where('availability.open', true)
            ->where('action', 'http://a.test/admin/pendaftar/tambah')
            ->where('steps', fn ($steps): bool => collect($steps)->flatMap(fn ($step) => $step['sections'])
                ->flatMap(fn ($section) => $section['fields'] ?? [])
                ->contains(fn ($field): bool => $field['key'] === 'full_name'))
            ->where('steps', fn ($steps): bool => collect($steps)->flatMap(fn ($step) => $step['sections'])
                ->every(fn ($section): bool => in_array($section['kind'], ['fields', 'statements'], true)))
            ->has('classes'));

    $props = mb_strtolower(json_encode($response->viewData('page')['props'], JSON_THROW_ON_ERROR));

    foreach (['income', 'occupation', 'education', 'dependants', 'penghasilan', 'pekerjaan', 'pendidikan', 'tanggungan'] as $word) {
        expect($props)->not->toContain($word);
    }
})->with(['umum', 'demo']);

it('lets only staff who may add applicants open and send the form', function (): void {
    $class = kirimSchool();
    $leader = tambahStaff(SchoolRole::Pimpinan);

    $this->actingAs($leader, 'web')->get('http://a.test/admin/pendaftar/tambah')->assertForbidden();
    tambah($leader, ['answers' => tambahAnswers($class), 'statements' => ['data_benar']])->assertForbidden();

    school('a');
    expect(Registration::query()->count())->toBe(0);
});

it('lets staff in while online registration is switched off', function (): void {
    $class = kirimSchool();
    schoolSetting('a', 'registration.online_open', false);
    $staff = tambahStaff();

    $this->actingAs($staff, 'web')->get('http://a.test/admin/pendaftar/tambah')
        ->assertInertia(fn (Assert $page): Assert => $page->where('availability.open', true));
    tambah($staff, ['answers' => tambahAnswers($class), 'statements' => ['data_benar']])->assertRedirect();

    school('a');
    expect(Registration::query()->sole()->channel)->toBe(RegistrationChannel::Admin);
});

it('lets staff in when the online quota of the wave is full', function (): void {
    $class = kirimSchool();
    school('a')->execute(static fn () => RegistrationWave::query()->update(['quota_mode' => 'online_limit', 'online_quota' => 0]));
    $staff = tambahStaff();

    tambah($staff, ['answers' => tambahAnswers($class), 'statements' => ['data_benar']])->assertRedirect();

    school('a');
    expect(Registration::query()->count())->toBe(1);
});

it('lets staff in when the wave quota is full, because staff can always register at school (D-047)', function (): void {
    $class = kirimSchool();
    school('a')->execute(static fn () => RegistrationWave::query()->update(['quota_mode' => 'close', 'quota' => 0]));
    $staff = tambahStaff();

    $this->actingAs($staff, 'web')->get('http://a.test/admin/pendaftar/tambah')
        ->assertInertia(fn (Assert $page): Assert => $page->where('availability.open', true));
    tambah($staff, ['answers' => tambahAnswers($class), 'statements' => ['data_benar']])->assertRedirect();

    school('a');
    expect(Registration::query()->count())->toBe(1);
});

it('saves a registration into a full class with a warning (D-255)', function (): void {
    $class = kirimSchool();
    school('a')->execute(static fn () => ClassType::query()->whereKey($class)->update(['quota' => 1]));
    kirimDraft($class, kirimAnswers($class, '3301010101140099'));
    kirim()->assertCreated();
    $staff = tambahStaff();

    $response = tambah($staff, ['answers' => tambahAnswers($class), 'statements' => ['data_benar']]);

    $response->assertRedirect();
    expect(StaffAccounts::flash($response)['warning'] ?? null)->toBe('Kelas ini sudah melewati kuota.');
    school('a');
    expect(Registration::query()->count())->toBe(2);
});

it('shows no quota warning while the class has room', function (): void {
    $class = kirimSchool();
    school('a')->execute(static fn () => ClassType::query()->whereKey($class)->update(['quota' => 5]));
    $staff = tambahStaff();

    $response = tambah($staff, ['answers' => tambahAnswers($class), 'statements' => ['data_benar']]);

    $response->assertRedirect();
    expect(StaffAccounts::flash($response))->not->toHaveKey('warning');
});

it('shows why when no wave is open or there is no current academic year', function (): void {
    $class = kirimSchool();
    school('a')->execute(static fn () => RegistrationWave::query()->update(['is_active' => false]));
    $staff = tambahStaff();

    tambah($staff, ['answers' => tambahAnswers($class), 'statements' => ['data_benar']])->assertJsonValidationErrors('form');

    school('a')->execute(static fn () => AcademicYear::query()->update(['is_current' => false]));
    $this->actingAs($staff, 'web')->get('http://a.test/admin/pendaftar/tambah')
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('availability.open', false)
            ->where('availability.message', trans('PendaftaranAturan.closed.no_academic_year')));

    school('a');
    expect(Registration::query()->count())->toBe(0);
});

it('checks the answers with the form rules and the statements, without the robot check or uploads', function (): void {
    $class = kirimSchool();
    resolve(PlatformSettings::class)->set('platform.turnstile.site_key', 'situs');
    resolve(PlatformSettings::class)->set('platform.turnstile.secret_key', 'rahasia');
    schoolSetting('a', 'registration.turnstile', true);
    $staff = tambahStaff();
    $answers = tambahAnswers($class);
    unset($answers['full_name']);

    tambah($staff, ['answers' => $answers, 'statements' => []])
        ->assertJsonValidationErrors(['form', 'answers.full_name', 'consent']);

    school('a');
    expect(Registration::query()->count())->toBe(0)
        ->and(RegistrationDraft::query()->count())->toBe(0);

    tambah($staff, ['answers' => tambahAnswers($class), 'statements' => ['data_benar']])
        ->assertRedirect();
});

it('records the family\'s "data benar" tick when the class has no statement', function (): void {
    $class = kirimSchool();
    school('a')->execute(static fn () => ClassStatement::query()->update(['is_active' => false]));
    $staff = tambahStaff();

    tambah($staff, ['answers' => tambahAnswers($class)])->assertJsonValidationErrors('consent');
    tambah($staff, ['answers' => tambahAnswers($class), 'confirm' => true])->assertRedirect();

    school('a');
    expect(ConsentRecord::query()->sole()->statement_code)->toBe('data_benar');
});

it('flags a possible duplicate quietly and still saves it', function (): void {
    $class = kirimSchool();
    $staff = tambahStaff();

    tambah($staff, ['answers' => tambahAnswers($class), 'statements' => ['data_benar']])->assertRedirect();
    tambah($staff, ['answers' => tambahAnswers($class), 'statements' => ['data_benar']])->assertRedirect();

    school('a');
    expect(Registration::query()->orderBy('id')->pluck('possible_duplicate')->all())->toBe([false, true])
        ->and(Registration::query()->get()->every(fn (Registration $registration): bool => $registration->method instanceof RegistrationMethod))->toBeTrue();
});
