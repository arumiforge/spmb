<?php

declare(strict_types=1);

use App\Modules\Pendaftaran\Applicant\Corrections\Corrections;
use App\Modules\Pendaftaran\Enums\ContactPhoneOwner;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Models\RegistrationHistory;
use App\Modules\Pendaftaran\Models\Student;
use App\Platform\Audit\Models\AuditLog;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\Feature\Pendaftaran\Applicant\StatusFixtures;
use Tests\Support\Applicants;
use Tests\Support\StaffAccounts;

/**
 * The applicant's corrections (`GET|PUT /cek-status/ubah`, D-148, D-246): address and contacts only, checked like
 * the form, a changed region name clears its code, audited as the applicant with a history entry.
 */
beforeEach(function (): void {
    school('a');
});

/**
 * @param  array<string, mixed>  $data
 */
function correct(Registration $registration, array $data): TestResponse
{
    $response = StatusFixtures::as($registration)->put('http://a.test/cek-status/ubah', $data);
    school('a');

    return $response;
}

/**
 * @return array<string, mixed>
 */
function correctionInput(array $overrides = []): array
{
    return [
        'locale' => 'id',
        'address' => 'Jalan Melati 7',
        'rt' => '5',
        'rw' => '6',
        'village' => 'Desa Baru',
        'district' => 'Kecamatan Contoh',
        'regency' => 'Kabupaten Contoh',
        'province' => 'Jawa Tengah',
        'postal_code' => '59312',
        'phone' => '',
        'contact_phone' => '+62 812-1111-2222',
        'contact_phone_owner' => 'father',
        'alt_phone' => '',
        'contact_email' => 'Orang.Tua@Contoh.test',
        ...$overrides,
    ];
}

function correctable(): Registration
{
    return Applicants::registration([
        'address' => 'Jalan Mawar 1',
        'rt' => '1',
        'rw' => '2',
        'village' => 'Desa Lama',
        'village_code' => '33.19.01.2001',
        'district' => 'Kecamatan Contoh',
        'district_code' => '33.19.01',
        'regency' => 'Kabupaten Contoh',
        'regency_code' => '33.19',
        'province' => 'Jawa Tengah',
        'province_code' => '33',
        'postal_code' => '59311',
    ]);
}

it('shows only the address and contact fields with their values', function (): void {
    $registration = correctable();

    StatusFixtures::as($registration)->get('http://a.test/cek-status/ubah')
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Pendaftaran/CekStatus/Ubah')
            ->where('number', $registration->registration_number)
            ->where('fields', function ($fields): bool {
                $fields = collect($fields);
                $keys = $fields->pluck('key')->all();

                return array_diff($keys, [...Corrections::STUDENT_KEYS, ...Corrections::REGISTRATION_KEYS]) === []
                    && in_array('address', $keys, true)
                    && in_array('contact_phone', $keys, true)
                    && $fields->firstWhere('key', 'address')['value'] === 'Jalan Mawar 1'
                    && ! array_key_exists('lookup', $fields->firstWhere('key', 'village'));
            })
            ->where('actions.save', 'http://a.test/cek-status/ubah')
            ->etc());
});

it('saves the corrections, clears the code of a changed region and audits them as the applicant', function (): void {
    $registration = correctable();

    $response = correct($registration, correctionInput())->assertRedirect('http://a.test/cek-status/data');

    $student = Student::query()->findOrFail($registration->student_id);
    $registration->refresh();
    $history = RegistrationHistory::query()->where('registration_id', $registration->id)->where('area', Corrections::HISTORY_AREA)->sole();

    expect(StaffAccounts::flash($response)['success'] ?? null)->toBe('Perubahan data sudah disimpan.')
        ->and($student->address)->toBe('Jalan Melati 7')
        ->and($student->rt)->toBe('5')
        ->and($student->village)->toBe('Desa Baru')
        ->and($student->village_code)->toBeNull()
        ->and($student->district_code)->toBe('33.19.01')
        ->and($student->postal_code)->toBe('59312')
        ->and($registration->contact_phone)->toBe('081211112222')
        ->and($registration->contact_phone_owner)->toBe(ContactPhoneOwner::Father)
        ->and($registration->contact_email)->toBe('orang.tua@contoh.test')
        ->and($history->to_value)->toBe('address,rt,rw,village,postal_code,contact_phone,contact_phone_owner,contact_email')
        ->and($history->changed_by)->toBeNull();

    foreach ([$student, $registration] as $model) {
        expect(AuditLog::query()
            ->where('auditable_type', $model->getMorphClass())
            ->where('auditable_id', (string) $model->id)
            ->where('event', 'updated')
            ->where('actor_type', 'guest')
            ->exists())->toBeTrue();
    }
});

it('changes nothing outside the address and contacts', function (): void {
    $registration = correctable();

    correct($registration, correctionInput([
        'full_name' => 'Nama Lain',
        'nik' => '3300000000009999',
        'status' => 'verified',
        'village_code' => '11.01.01.2001',
        'registration_number' => 'X-1',
    ]))->assertRedirect();

    $student = Student::query()->findOrFail($registration->student_id);
    $registration->refresh();

    expect($student->full_name)->toBe('Murid Contoh')
        ->and($student->nik)->toBe('3300000000000001')
        ->and($student->village_code)->toBeNull()
        ->and($registration->status)->toBe(RegistrationStatus::Registered)
        ->and($registration->registration_number)->toStartWith('TEST-');
});

it('writes nothing when nothing changed', function (): void {
    $registration = correctable();
    correct($registration, correctionInput())->assertRedirect();

    $response = correct($registration->refresh(), correctionInput());

    expect(StaffAccounts::flash($response)['success'] ?? null)->toBe('Tidak ada data yang berubah.')
        ->and(RegistrationHistory::query()->where('area', Corrections::HISTORY_AREA)->count())->toBe(1);
});

it('checks the answers like the form', function (): void {
    $registration = correctable();

    StatusFixtures::as($registration)
        ->putJson('http://a.test/cek-status/ubah', correctionInput(['address' => '', 'contact_phone' => '12345', 'contact_email' => 'bukan-email', 'postal_code' => '12']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['address', 'contact_phone', 'contact_email', 'postal_code']);
    school('a');

    expect(Student::query()->findOrFail($registration->student_id)->address)->toBe('Jalan Mawar 1')
        ->and(RegistrationHistory::query()->where('area', Corrections::HISTORY_AREA)->count())->toBe(0);
});

it('is closed while corrections are off or the registration is cancelled', function (string $case): void {
    $registration = correctable();

    if ($case === 'off') {
        resolve(SchoolSettings::class)->set('status_page.corrections_enabled', false);
    } else {
        $registration->forceFill(['status' => RegistrationStatus::Cancelled])->save();
    }

    $page = StatusFixtures::as($registration)->get('http://a.test/cek-status/ubah')->assertRedirect('http://a.test/cek-status/data');
    school('a');
    $save = correct($registration, correctionInput())->assertRedirect('http://a.test/cek-status/data');

    expect(StaffAccounts::flash($page)['warning'] ?? null)->toBe(trans('PendaftaranStatusData.corrections_closed'))
        ->and(StaffAccounts::flash($save)['warning'] ?? null)->toBe(trans('PendaftaranStatusData.corrections_closed'))
        ->and(Student::query()->findOrFail($registration->student_id)->address)->toBe('Jalan Mawar 1');
})->with(['off', 'cancelled']);

it('answers in the page\'s language', function (): void {
    $registration = correctable();

    $response = correct($registration, correctionInput(['locale' => 'en']))->assertRedirect('http://a.test/en/cek-status/data');

    expect(StaffAccounts::flash($response)['success'] ?? null)->toBe('Your changes have been saved.');
});
