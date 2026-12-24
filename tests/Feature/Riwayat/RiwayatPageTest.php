<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Models\User;
use App\Modules\Pendaftaran\Models\Guardian;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Models\Student;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Situs\Models\SiteNewsItem;
use App\Platform\Audit\AuditEvent;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Applicants;
use Tests\Support\StaffAccounts;

require_once __DIR__.'/Support.php';

beforeEach(function (): void {
    school('a')->makeCurrent();
    $this->admin = StaffAccounts::make(SchoolRole::AdminSekolah, attributes: ['name' => 'Bu Petugas Contoh']);
});

it('is only for staff who may read the history', function (string $path): void {
    $this->get(RIWAYAT_URL.$path)->assertRedirect();

    school('a')->makeCurrent();
    $officer = StaffAccounts::make(permissions: ['pendaftar.view']);
    $this->actingAs($officer, 'web')->get(RIWAYAT_URL.$path)->assertForbidden();

    school('a')->makeCurrent();
    $reader = StaffAccounts::make(permissions: ['audit.view']);
    $this->actingAs($reader, 'web')->get(RIWAYAT_URL.$path)->assertOk();
    $this->post(RIWAYAT_URL.$path)->assertStatus(405);
    $this->delete(RIWAYAT_URL.$path)->assertStatus(405);
})->with(['changes' => '', 'registrations' => '/pendaftaran']);

it('lists changes newest first with readable names', function (): void {
    $this->actingAs($this->admin, 'web');
    $class = ClassType::factory()->create(['name' => 'Kelas Contoh']);
    $class->update(['name' => 'Kelas Contoh Baru', 'quota' => 40]);

    $this->get(RIWAYAT_URL)->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Riwayat/Index')
        ->where('opened', null)
        ->where('entries.data.0.subject', 'Kelas Contoh Baru')
        ->where('entries.data.0.kind', 'Kelas')
        ->where('entries.data.0.eventLabel', 'Diubah')
        ->where('entries.data.0.summary', 'Nama, Kuota')
        ->where('entries.data.0.actor', 'Bu Petugas Contoh')
        ->where('entries.data.1.eventLabel', 'Ditambahkan'));
});

it('filters by search, staff, event, kind and dates', function (string $query, array $subjects): void {
    $other = StaffAccounts::make(attributes: ['name' => 'Pak Lain Contoh', 'username' => 'pak-lain']);
    DB::connection('tenant')->statement('truncate audit_logs');

    $this->travelTo('2027-02-01 16:30:00'); // 23.30 on 1 February in Jakarta
    $this->actingAs($other, 'web');
    $wave = RegistrationWave::factory()->create(['name' => 'Gelombang Uji']);
    $this->travelTo('2027-02-01 17:30:00'); // 00.30 on 2 February in Jakarta
    $this->actingAs($this->admin, 'web');
    ClassType::factory()->create(['name' => 'Kelas Uji']);
    $wave->update(['name' => 'Gelombang Uji Dua']);

    $query = strtr($query, ['{admin}' => (string) $this->admin->id]);
    $rows = riwayatProps($this->get(RIWAYAT_URL.$query))['entries']['data'];

    expect(array_values(array_unique(array_column(
        array_filter($rows, static fn (array $row): bool => $row['kind'] !== 'Tahun ajaran'),
        'subject',
    ))))->toBe($subjects);
})->with([
    'search a record' => ['?q=gelombang+uji', ['Gelombang Uji Dua']],
    'search a staff member' => ['?q=pak-lain', ['Gelombang Uji Dua']],
    'search nothing' => ['?q=tidak-ada', []],
    'staff' => ['?filter[petugas]={admin}&filter[data]=kelas', ['Kelas Uji']],
    'system' => ['?filter[petugas]=sistem', []],
    'event' => ['?filter[kegiatan]=updated', ['Gelombang Uji Dua']],
    'kind' => ['?filter[data]=kelas', ['Kelas Uji']],
    'other data' => ['?filter[data]=lainnya', []],
    'until, in the school time zone' => ['?filter[sampai]=2027-02-01', ['Gelombang Uji Dua']],
    'from, in the school time zone' => ['?filter[dari]=2027-02-02&filter[data]=kelas', ['Kelas Uji']],
    'from after everything' => ['?filter[dari]=2027-02-03', []],
    'values that mean nothing' => ['?filter[data]=apa&filter[kegiatan]=x&filter[dari]=2027-13-40&filter[petugas]=x', ['Gelombang Uji Dua', 'Kelas Uji']],
]);

it('finds everything of an applicant by name and by number', function (): void {
    $registration = Applicants::registration(['full_name' => 'Siti Pencarian']);
    Applicants::registration(['full_name' => 'Budi Lainnya'], wave: $registration->wave);

    $byName = riwayatProps($this->actingAs($this->admin, 'web')->get(RIWAYAT_URL.'?q=siti+pencarian'))['entries']['data'];
    $byNumber = riwayatProps($this->get(RIWAYAT_URL.'?q='.$registration->registration_number))['entries']['data'];

    expect(array_column($byName, 'subject'))->toBe([
        $registration->registration_number.' (Siti Pencarian)', 'Ibu Siti Pencarian', 'Ayah Siti Pencarian', 'Siti Pencarian',
    ])->and($byNumber)->toHaveCount(1);
});

it('pages on the server without a query per row', function (): void {
    $first = Applicants::registration();
    foreach (range(1, 12) as $index) {
        Applicants::registration(wave: $first->wave, classType: $first->classType);
    }

    $this->actingAs($this->admin, 'web')->get(RIWAYAT_URL)->assertOk();
    $few = riwayatQueries(fn () => $this->get(RIWAYAT_URL.'?per_page=25')->assertOk());
    $many = riwayatQueries(fn () => $this->get(RIWAYAT_URL.'?per_page=50')->assertOk());
    $pageOne = riwayatProps($this->get(RIWAYAT_URL.'?per_page=50'))['entries'];
    $pageTwo = riwayatProps($this->get(RIWAYAT_URL.'?per_page=50&page=2'))['entries'];

    expect($pageOne['data'])->toHaveCount(50)
        ->and($pageTwo['data'][0]['id'])->toBeLessThan($pageOne['data'][49]['id'])
        // Longer pages can hold more kinds of records: one query per kind, never one per row.
        ->and($many)->toBeLessThanOrEqual($few + 6);
});

it('opens an entry with readable values before and after', function (): void {
    $this->actingAs($this->admin, 'web');
    $registration = Applicants::registration();
    $wave = RegistrationWave::factory()->create(['name' => 'Gelombang Tujuan']);
    $waveName = $registration->wave->name;
    $id = riwayatRow(Registration::class, $registration->id,
        ['wave_id' => $registration->wave_id, 'has_guardian' => false, 'status' => 'registered', 'notes' => null, 'registered_at' => '2027-02-01T17:30:00+00:00', 'unknown_thing' => 'a'],
        ['wave_id' => $wave->id, 'has_guardian' => true, 'status' => 'verified', 'notes' => 'Baik', 'registered_at' => '2027-02-02T02:00:00.000000Z', 'unknown_thing' => 'b'],
    );

    $entry = riwayatProps($this->get(RIWAYAT_URL.'?catatan='.$id))['opened'];

    expect($entry['registrationUrl'])->toContain((string) $registration->id)
        ->and(riwayatChanges($entry))->toEqual([
            'Gelombang' => [$waveName, 'Gelombang Tujuan'],
            'Punya wali' => ['Tidak', 'Ya'],
            'Status' => ['Terdaftar', 'Terverifikasi'],
            'Catatan' => ['', 'Baik'],
            'Mendaftar pada' => ['2 Februari 2027, 00.30', '2 Februari 2027, 09.00'],
            'Isian lain' => ['a', 'b'],
        ]);
});

it('splits translated values, lists and settings into plain lines', function (string $type, ?string $id, array $new, array $expected): void {
    $row = riwayatRow($type, $id, null, $new, AuditEvent::SettingChanged);
    $entry = riwayatProps($this->actingAs($this->admin, 'web')->get(RIWAYAT_URL.'?catatan='.$row))['opened'];

    expect(riwayatChanges($entry))->toEqual(array_map(static fn (string $after): array => [null, $after], $expected))
        ->and(json_encode($entry))->not->toContain('App\\\\')->not->toContain('{\"');
})->with([
    'columns per language' => [SiteNewsItem::class, '1', ['text' => 'Halo', 'text_en' => 'Hello', 'is_active' => true], ['Isi' => 'Halo', 'Isi (bahasa Inggris)' => 'Hello', 'Dipakai' => 'Ya']],
    'staff' => [User::class, '1', ['roles' => ['admin-sekolah'], 'method' => 'kata_sandi', 'interview_access' => 'view'], ['Tugas' => 'Admin Sekolah', 'Cara masuk' => 'Kata sandi', 'Akses wawancara' => 'Boleh melihat hasil wawancara']],
    'a choice' => ['setting', 'school.timezone', ['school.timezone' => 'Asia/Jakarta'], ['Zona waktu' => 'WIB (Jakarta)']],
    'a list' => ['setting', 'site.menu', ['site.menu' => ['jadwal', 'panduan']], ['Halaman di menu situs' => 'Jadwal | Panduan']],
    'nested data' => ['setting', 'site.footer_links', ['site.footer_links' => [['label' => ['id' => 'Peta', 'en' => 'Map'], 'url' => 'https://contoh.test']]], ['Tautan di kaki halaman' => 'Alamat tautan: https://contoh.test · Tulisan: Inggris: Map, Indonesia: Peta']],
]);

it('names the applicant, the system and the support team', function (): void {
    foreach (['guest' => 'Pendaftar', 'console' => 'Sistem', 'platform_user' => 'Tim dukungan'] as $type => $label) {
        school('a')->makeCurrent();
        DB::connection('tenant')->table('audit_logs')->insert([
            'event' => 'updated', 'auditable_type' => 'thing', 'auditable_id' => '1', 'actor_type' => $type,
            'actor_id' => '7', 'actor_name' => 'Nama Asli Dukungan', 'created_at' => now(),
        ]);

        $response = $this->actingAs($this->admin, 'web')->get(RIWAYAT_URL);
        expect(riwayatProps($response)['entries']['data'][0]['actor'])->toBe($label);
        $response->assertDontSee('Nama Asli Dukungan');
    }
});

it('hides secrets and masked values on the server', function (): void {
    $id = riwayatRow(User::class, $this->admin->id,
        ['password' => 'diubah', 'two_factor_secret' => 'RAHASIA-BOCOR', 'name' => 'Lama'],
        ['password' => 'diubah', 'two_factor_secret' => 'RAHASIA-BOCOR-2', 'name' => 'Baru'],
    );

    $response = $this->actingAs($this->admin, 'web')->get(RIWAYAT_URL.'?catatan='.$id)->assertDontSee('RAHASIA-BOCOR');

    expect(riwayatChanges(riwayatProps($response)['opened']))->toEqual([
        'Kata sandi' => ['disembunyikan', 'disembunyikan'],
        'Kode keamanan tambahan' => ['disembunyikan', 'disembunyikan'],
        'Nama' => ['Lama', 'Baru'],
    ]);
});

it('shows identity numbers only to staff who may open applicants', function (): void {
    $student = Applicants::student();
    $id = riwayatRow(Student::class, $student->id, ['nik' => '3300000000000009', 'nisn' => null], ['nik' => 'diubah', 'nisn' => '0140000009']);

    $allowed = riwayatProps($this->actingAs($this->admin, 'web')->get(RIWAYAT_URL.'?catatan='.$id))['opened'];
    expect(riwayatChanges($allowed))->toBe(['NIK' => ['3300000000000009', 'disembunyikan'], 'NISN' => ['', '0140000009']]);

    school('a')->makeCurrent();
    $reader = StaffAccounts::make(permissions: ['audit.view']);
    $response = $this->actingAs($reader, 'web')->get(RIWAYAT_URL.'?catatan='.$id)
        ->assertDontSee('3300000000000009')->assertDontSee('0140000009');
    expect(riwayatChanges(riwayatProps($response)['opened'])['NIK'])->toBe(['disembunyikan', 'disembunyikan']);
});

it('never shows family economy data (D-126)', function (): void {
    $this->actingAs($this->admin, 'web');
    $registration = Applicants::registration();
    $guardian = Guardian::query()->firstOrFail();
    $guardianRow = riwayatRow(Guardian::class, $guardian->id,
        ['name' => 'Lama', 'occupation' => 'BOCOR-1', 'income_range' => 'BOCOR-2', 'last_education' => 'BOCOR-3'],
        ['name' => 'Baru', 'occupation' => 'BOCOR-4', 'income_range' => 'BOCOR-5', 'last_education' => 'BOCOR-6', 'dependents_count' => 'BOCOR-7'],
    );
    $answersRow = riwayatRow(Registration::class, $registration->id,
        ['custom_fields' => ['penghasilan_ayah' => 'BOCOR-8', 'hobi' => 'Membaca']],
        ['custom_fields' => ['penghasilan_ayah' => 'BOCOR-9', 'hobi' => 'Melukis']],
    );
    $onlyRow = riwayatRow('App\\Modules\\Tes\\Models\\Wawancara', 1, ['pekerjaan' => 'BOCOR-10'], ['pekerjaan' => 'BOCOR-11']);

    $changes = [];
    foreach ([$guardianRow, $answersRow, $onlyRow] as $id) {
        $response = $this->get(RIWAYAT_URL.'?catatan='.$id);
        expect((string) $response->getContent())->not->toContain('BOCOR')
            ->and(json_encode(riwayatProps($response)))->not->toMatch('/penghasilan|pekerjaan|income|occupation|education|dependents/i');
        $changes[] = riwayatChanges(riwayatProps($response)['opened']);
        $leftOut = riwayatProps($response)['opened']['leftOut'];
    }

    expect($changes)->toBe([['Nama' => ['Lama', 'Baru']], ['Pertanyaan tambahan' => ['Membaca', 'Melukis']], []])
        ->and($leftOut)->toBeTrue();
});

it('has a label for every column of the audited data', function (): void {
    $registration = Applicants::registration()->refresh();
    $missing = [];

    foreach ([$registration, $registration->student->refresh(), Guardian::query()->firstOrFail(), $this->admin->refresh(), $registration->wave, $registration->classType->refresh()] as $record) {
        school('a')->makeCurrent();
        $id = riwayatRow($record::class, $record->getKey(), null, array_map(static fn (): string => 'isi', $record->getAttributes()));
        $labels = array_column(riwayatProps($this->actingAs($this->admin, 'web')->get(RIWAYAT_URL.'?catatan='.$id))['opened']['changes'], 'label');

        if (in_array('Isian lain', $labels, true)) {
            $missing[] = $record::class;
        }
    }

    expect($missing)->toBe([]);
});

it('does not break on an entry that does not exist', function (string $id): void {
    $props = riwayatProps($this->actingAs($this->admin, 'web')->get(RIWAYAT_URL.'?catatan='.$id));

    expect($props['opened'])->toBeNull();
})->with(['99999999', 'abc', '0']);
