<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Modules\Pendaftaran\Enums\RegistrationChannel;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Guardian;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Models\RegistrationHistory;
use App\Modules\Pendaftaran\Models\Student;
use App\Modules\Pengaturan\Enums\QuotaMode;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Platform\Audit\Models\AuditLog;
use Tests\Support\Applicants;
use Tests\Support\StaffAccounts;

/**
 * Staff changes to a registration, each with a reason (D-251): answers, class and wave (number frozen, quota per
 * wave), cancel, restore and delete, with history and audit rows.
 */
beforeEach(function (): void {
    school('a');
});

/** @return list<RegistrationHistory> */
function changesHistory(Registration $registration): array
{
    school('a');

    return array_values(RegistrationHistory::query()->where('registration_id', $registration->id)->orderBy('id')->get()->all());
}

it('saves changed answers with a reason, history and audit', function (): void {
    $registration = Applicants::registration(student: ['full_name' => 'Siti Aminah']);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $response = $this->actingAs($admin, 'web')->from("http://a.test/admin/pendaftar/{$registration->id}")
        ->put("http://a.test/admin/pendaftar/{$registration->id}", [
            'answers' => ['full_name' => 'Siti Aminah Zahra', 'father_name' => 'Bapak Ahmad', 'contact_email' => 'ortu@contoh.test'],
            'reason' => 'Sesuai akta kelahiran',
        ])
        ->assertRedirect("http://a.test/admin/pendaftar/{$registration->id}")
        ->assertSessionHasNoErrors();

    expect(StaffAccounts::flash($response))->toMatchArray(['success' => 'Perubahan data sudah disimpan.']);

    school('a');
    $fresh = Registration::query()->with('student')->findOrFail($registration->id);
    $father = Guardian::query()->where('student_id', $fresh->student_id)->where('relation', 'father')->firstOrFail();
    $history = collect(changesHistory($registration));

    expect($fresh->student->full_name)->toBe('Siti Aminah Zahra')
        ->and($fresh->contact_email)->toBe('ortu@contoh.test')
        ->and($fresh->registration_number)->toBe($registration->registration_number)
        ->and($father->name)->toBe('Bapak Ahmad')
        ->and($history->pluck('area')->all())->toBe(['data_student', 'data_guardians', 'data_contact'])
        ->and($history->pluck('reason')->unique()->all())->toBe(['Sesuai akta kelahiran'])
        ->and($history->every(fn (RegistrationHistory $row): bool => $row->changed_by === $admin->id))->toBeTrue()
        ->and($history->firstWhere('area', 'data_student')?->to_value)->toBe('Nama lengkap')
        ->and(AuditLog::query()->where('auditable_id', (string) $fresh->student_id)->where('event', 'updated')->exists())->toBeTrue()
        ->and(AuditLog::query()->where('auditable_id', (string) $fresh->id)->where('event', 'updated')->exists())->toBeTrue();
});

it('needs a reason for every change', function (string $method, string $path, array $data): void {
    $registration = Applicants::registration();
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->{$method.'Json'}("http://a.test/admin/pendaftar/{$registration->id}{$path}", $data)
        ->assertJsonValidationErrors(['reason' => 'Tulis alasan perubahannya dulu.']);

    expect(changesHistory($registration))->toBe([]);
})->with([
    'answers' => ['put', '', ['answers' => ['full_name' => 'Nama Baru']]],
    'class and wave' => ['put', '/kelas-gelombang', ['class_type_id' => 1, 'wave_id' => 1]],
    'cancel' => ['post', '/batal', []],
    'restore' => ['post', '/pulihkan', []],
    'delete' => ['delete', '', []],
]);

it('checks changed answers with the form rules', function (): void {
    $registration = Applicants::registration();
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->putJson("http://a.test/admin/pendaftar/{$registration->id}", [
        'answers' => ['nik' => '123', 'full_name' => ''],
        'reason' => 'Perbaikan data',
    ])->assertJsonValidationErrors(['answers.nik' => 'NIK harus 16 angka.', 'answers.full_name']);

    school('a');
    expect(Student::query()->findOrFail($registration->student_id)->nik)->toBe('3300000000000001');
});

it('keeps the blind index and the duplicate flags up to date when the NIK changes', function (): void {
    $first = Applicants::registration(student: ['full_name' => 'Anak Pertama', 'nisn' => '0140000011']);
    $second = Applicants::registration(student: ['full_name' => 'Anak Kedua', 'nisn' => '0140000012'], registration: ['possible_duplicate' => true], wave: $first->wave);
    $first->forceFill(['possible_duplicate' => true])->save();
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->put("http://a.test/admin/pendaftar/{$second->id}", [
        'answers' => ['nik' => '3300000000000099'],
        'reason' => 'NIK salah ketik',
    ])->assertSessionHasNoErrors();

    school('a');
    expect(Registration::query()->findOrFail($second->id)->possible_duplicate)->toBeFalse()
        ->and(Registration::query()->findOrFail($first->id)->possible_duplicate)->toBeFalse()
        ->and(Student::query()->where('nik_bidx', Student::query()->findOrFail($second->student_id)->nik_bidx)->count())->toBe(1);

    $this->actingAs($admin, 'web')->put("http://a.test/admin/pendaftar/{$second->id}", [
        'answers' => ['nik' => '3300000000000001'],
        'reason' => 'NIK dikembalikan',
    ])->assertSessionHasNoErrors();

    school('a');
    expect(Registration::query()->findOrFail($second->id)->possible_duplicate)->toBeTrue()
        ->and(Registration::query()->findOrFail($first->id)->possible_duplicate)->toBeTrue();
});

it('moves class and wave but keeps the number and the first values', function (): void {
    $registration = Applicants::registration();
    $class = ClassType::factory()->create();
    $wave = RegistrationWave::factory()->create(['academic_year_id' => $registration->academic_year_id, 'number' => 2]);
    $admin = StaffAccounts::make(SchoolRole::Panitia);

    $this->actingAs($admin, 'web')->put("http://a.test/admin/pendaftar/{$registration->id}/kelas-gelombang", [
        'class_type_id' => $class->id,
        'wave_id' => $wave->id,
        'reason' => 'Permintaan orang tua',
    ])->assertSessionHasNoErrors();

    school('a');
    $fresh = Registration::query()->findOrFail($registration->id);
    $history = collect(changesHistory($registration));

    expect($fresh->class_type_id)->toBe($class->id)
        ->and($fresh->wave_id)->toBe($wave->id)
        ->and($fresh->registration_number)->toBe($registration->registration_number)
        ->and($fresh->initial_wave_number)->toBe($registration->initial_wave_number)
        ->and($fresh->initial_class_code)->toBe($registration->initial_class_code)
        ->and($history->pluck('area')->all())->toBe(['wave', 'class'])
        ->and($history->firstWhere('area', 'class')?->to_value)->toBe($class->name);
});

it('moves into a full wave with a warning instead of a refusal (D-255)', function (): void {
    $registration = Applicants::registration();
    $full = RegistrationWave::factory()->create([
        'academic_year_id' => $registration->academic_year_id,
        'number' => 2,
        'quota' => 1,
        'quota_mode' => QuotaMode::Close,
    ]);
    Applicants::registration(student: ['nik' => '3300000000000077', 'nisn' => '0140000077', 'full_name' => 'Anak Lain'], wave: $full);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $response = $this->actingAs($admin, 'web')->put("http://a.test/admin/pendaftar/{$registration->id}/kelas-gelombang", [
        'class_type_id' => $registration->class_type_id,
        'wave_id' => $full->id,
        'reason' => 'Pindah gelombang',
    ])->assertSessionHasNoErrors();

    expect(StaffAccounts::flash($response))->toMatchArray([
        'success' => 'Kelas atau gelombang sudah diganti.',
        'warning' => 'Gelombang ini sudah melewati kuota.',
    ]);

    school('a');
    expect(Registration::query()->findOrFail($registration->id)->wave_id)->toBe($full->id)
        ->and(collect(changesHistory($registration))->pluck('area')->all())->toBe(['wave']);
});

it('moves into a full class with a warning, and warns about nothing while there is room (D-255)', function (): void {
    $registration = Applicants::registration();
    $class = ClassType::factory()->create(['quota' => 1]);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    $other = Applicants::registration(student: ['nik' => '3300000000000080', 'nisn' => '0140000080', 'full_name' => 'Anak Lain'], wave: $registration->wave);
    $url = 'http://a.test/admin/pendaftar/%d/kelas-gelombang';

    $room = $this->actingAs($admin, 'web')->put(sprintf($url, $other->id), [
        'class_type_id' => $class->id,
        'wave_id' => $other->wave_id,
        'reason' => 'Pindah kelas',
    ])->assertSessionHasNoErrors();

    expect(StaffAccounts::flash($room))->not->toHaveKey('warning');

    $full = $this->actingAs($admin, 'web')->put(sprintf($url, $registration->id), [
        'class_type_id' => $class->id,
        'wave_id' => $registration->wave_id,
        'reason' => 'Pindah kelas',
    ])->assertSessionHasNoErrors();

    expect(StaffAccounts::flash($full)['warning'] ?? null)->toBe('Kelas ini sudah melewati kuota.');

    school('a');
    expect(Registration::query()->where('class_type_id', $class->id)->count())->toBe(2);
});

it('lets staff move an admin registration past an online limit', function (): void {
    $registration = Applicants::registration(registration: ['channel' => RegistrationChannel::Admin]);
    $limited = RegistrationWave::factory()->create([
        'academic_year_id' => $registration->academic_year_id,
        'number' => 2,
        'quota' => 10,
        'quota_mode' => QuotaMode::OnlineLimit,
        'online_quota' => 1,
    ]);
    Applicants::registration(student: ['nik' => '3300000000000078', 'nisn' => '0140000078', 'full_name' => 'Anak Daring'], registration: ['channel' => RegistrationChannel::Public], wave: $limited);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->put("http://a.test/admin/pendaftar/{$registration->id}/kelas-gelombang", [
        'class_type_id' => $registration->class_type_id,
        'wave_id' => $limited->id,
        'reason' => 'Pindah gelombang',
    ])->assertSessionHasNoErrors();

    school('a');
    expect(Registration::query()->findOrFail($registration->id)->wave_id)->toBe($limited->id);
});

it('cancels and restores with the status it had before', function (): void {
    $registration = Applicants::registration(registration: ['status' => RegistrationStatus::Verified]);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    $url = "http://a.test/admin/pendaftar/{$registration->id}";

    $this->actingAs($admin, 'web')->post("{$url}/batal", ['reason' => 'Orang tua mundur'])->assertSessionHasNoErrors();
    school('a');
    expect(Registration::query()->findOrFail($registration->id)->status)->toBe(RegistrationStatus::Cancelled);

    $this->actingAs($admin, 'web')->putJson($url, ['answers' => ['full_name' => 'Nama Baru'], 'reason' => 'Coba ubah'])
        ->assertJsonValidationErrors(['form']);
    $this->actingAs($admin, 'web')->postJson("{$url}/batal", ['reason' => 'Batal lagi'])->assertJsonValidationErrors(['form']);

    $this->actingAs($admin, 'web')->post("{$url}/pulihkan", ['reason' => 'Orang tua jadi daftar'])->assertSessionHasNoErrors();
    school('a');
    $history = collect(changesHistory($registration));

    expect(Registration::query()->findOrFail($registration->id)->status)->toBe(RegistrationStatus::Verified)
        ->and($history->map(fn (RegistrationHistory $row): array => [$row->area, $row->from_value, $row->to_value])->all())->toBe([
            ['status', 'verified', 'cancelled'],
            ['status', 'cancelled', 'verified'],
        ]);

    $this->actingAs($admin, 'web')->postJson("{$url}/pulihkan", ['reason' => 'Pulihkan lagi'])->assertJsonValidationErrors(['form']);
});

it('restores into a full wave and class with a warning (D-255)', function (): void {
    $wave = RegistrationWave::factory()->create(['quota' => 1, 'quota_mode' => QuotaMode::Close]);
    $class = ClassType::factory()->create(['quota' => 1]);
    $registration = Applicants::registration(registration: ['status' => RegistrationStatus::Cancelled], wave: $wave, classType: $class);
    Applicants::registration(student: ['nik' => '3300000000000079', 'nisn' => '0140000079', 'full_name' => 'Anak Lain'], wave: $wave, classType: $class);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $response = $this->actingAs($admin, 'web')->post("http://a.test/admin/pendaftar/{$registration->id}/pulihkan", ['reason' => 'Coba pulihkan'])
        ->assertSessionHasNoErrors();

    expect(StaffAccounts::flash($response))->toMatchArray([
        'success' => 'Pendaftaran sudah dipulihkan.',
        'warning' => 'Gelombang ini sudah melewati kuota. Kelas ini sudah melewati kuota.',
    ]);

    school('a');
    expect(Registration::query()->findOrFail($registration->id)->status)->toBe(RegistrationStatus::Registered);
});

it('deletes softly with a reason and goes back to the list', function (): void {
    $first = Applicants::registration(registration: ['possible_duplicate' => true]);
    $second = Applicants::registration(registration: ['possible_duplicate' => true], wave: $first->wave);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->delete("http://a.test/admin/pendaftar/{$second->id}", ['reason' => 'Pendaftaran dobel'])
        ->assertRedirect('http://a.test/admin/pendaftar');

    school('a');
    expect(Registration::query()->find($second->id))->toBeNull()
        ->and(Registration::withTrashed()->find($second->id)?->trashed())->toBeTrue()
        ->and(Registration::query()->findOrFail($first->id)->possible_duplicate)->toBeFalse()
        ->and(collect(changesHistory($second))->pluck('area')->all())->toBe(['deleted'])
        ->and(AuditLog::query()->where('auditable_id', (string) $second->id)->where('event', 'deleted')->exists())->toBeTrue();
});

it('lets only the right roles change', function (string $method, string $path, SchoolRole $role, bool $allowed): void {
    $registration = Applicants::registration();
    $user = StaffAccounts::make($role);

    $response = $this->actingAs($user, 'web')->{$method}("http://a.test/admin/pendaftar/{$registration->id}{$path}", ['reason' => 'Alasan uji']);

    $allowed ? $response->assertRedirect() : $response->assertForbidden();
})->with([
    'panitia updates' => ['put', '', SchoolRole::Panitia, true],
    'bendahara updates' => ['put', '', SchoolRole::Bendahara, false],
    'panitia moves' => ['put', '/kelas-gelombang', SchoolRole::Panitia, true],
    'pimpinan moves' => ['put', '/kelas-gelombang', SchoolRole::Pimpinan, false],
    'panitia cancels' => ['post', '/batal', SchoolRole::Panitia, true],
    'petugas tes cancels' => ['post', '/batal', SchoolRole::PetugasTes, false],
    'panitia restores' => ['post', '/pulihkan', SchoolRole::Panitia, true],
    'bendahara restores' => ['post', '/pulihkan', SchoolRole::Bendahara, false],
    'admin deletes' => ['delete', '', SchoolRole::AdminSekolah, true],
    'panitia deletes' => ['delete', '', SchoolRole::Panitia, false],
]);

it('sends guests away from every change', function (string $method, string $path): void {
    $registration = Applicants::registration();

    $this->{$method}("http://a.test/admin/pendaftar/{$registration->id}{$path}", ['reason' => 'Alasan uji'])->assertRedirect();

    school('a');
    expect(changesHistory($registration))->toBe([]);
})->with([
    ['put', ''],
    ['put', '/kelas-gelombang'],
    ['post', '/batal'],
    ['post', '/pulihkan'],
    ['delete', ''],
]);
