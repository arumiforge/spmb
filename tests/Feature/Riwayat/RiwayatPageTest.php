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
use App\Modules\Tes\Models\TestHoliday;
use App\Modules\Tes\Models\TestRoom;
use App\Modules\Tes\Models\TestSession;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\Models\AuditLog;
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
    $this->get(RIWAYAT_PERUBAHAN_URL.$path)->assertRedirect();

    school('a')->makeCurrent();
    $officer = StaffAccounts::make(permissions: ['pendaftar.view']);
    $this->actingAs($officer, 'web')->get(RIWAYAT_PERUBAHAN_URL.$path)->assertForbidden();

    school('a')->makeCurrent();
    $reader = StaffAccounts::make(permissions: ['audit.view']);
    $this->actingAs($reader, 'web')->get(RIWAYAT_PERUBAHAN_URL.$path)->assertOk();
    $this->post(RIWAYAT_PERUBAHAN_URL.$path)->assertStatus(405);
    $this->delete(RIWAYAT_PERUBAHAN_URL.$path)->assertStatus(405);
})->with(['changes' => '', 'registrations' => '/pendaftaran']);

it('lists changes newest first with readable names', function (): void {
    $this->actingAs($this->admin, 'web');
    $class = ClassType::factory()->create(['name' => 'Kelas Contoh']);
    $class->update(['name' => 'Kelas Contoh Baru', 'quota' => 40]);

    $this->get(RIWAYAT_PERUBAHAN_URL)->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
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
    $rows = riwayatProps($this->get(RIWAYAT_PERUBAHAN_URL.$query))['entries']['data'];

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

    $byName = riwayatProps($this->actingAs($this->admin, 'web')->get(RIWAYAT_PERUBAHAN_URL.'?q=siti+pencarian'))['entries']['data'];
    $byNumber = riwayatProps($this->get(RIWAYAT_PERUBAHAN_URL.'?q='.$registration->registration_number))['entries']['data'];

    expect(array_column($byName, 'subject'))->toBe([
        $registration->registration_number.' (Siti Pencarian)', 'Ibu Siti Pencarian', 'Ayah Siti Pencarian', 'Siti Pencarian',
    ])->and($byNumber)->toHaveCount(1);
});

it('pages on the server without a query per row', function (): void {
    $first = Applicants::registration();
    foreach (range(1, 12) as $index) {
        Applicants::registration(wave: $first->wave, classType: $first->classType);
    }

    $this->actingAs($this->admin, 'web')->get(RIWAYAT_PERUBAHAN_URL)->assertOk();
    $few = riwayatQueries(fn () => $this->get(RIWAYAT_PERUBAHAN_URL.'?per_page=25')->assertOk());
    $many = riwayatQueries(fn () => $this->get(RIWAYAT_PERUBAHAN_URL.'?per_page=50')->assertOk());
    $pageOne = riwayatProps($this->get(RIWAYAT_PERUBAHAN_URL.'?per_page=50'))['entries'];
    $pageTwo = riwayatProps($this->get(RIWAYAT_PERUBAHAN_URL.'?per_page=50&page=2'))['entries'];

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

    $entry = riwayatProps($this->get(RIWAYAT_PERUBAHAN_URL.'?catatan='.$id))['opened'];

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
    $entry = riwayatProps($this->actingAs($this->admin, 'web')->get(RIWAYAT_PERUBAHAN_URL.'?catatan='.$row))['opened'];

    expect(riwayatChanges($entry))->toEqual(array_map(static fn (string $after): array => [null, $after], $expected))
        ->and(json_encode($entry))->not->toContain('App\\\\')->not->toContain('{\"');
})->with([
    'columns per language' => [SiteNewsItem::class, '1', ['text' => 'Halo', 'text_en' => 'Hello', 'is_active' => true], ['Isi' => 'Halo', 'Isi (bahasa Inggris)' => 'Hello', 'Dipakai' => 'Ya']],
    'staff' => [User::class, '1', ['roles' => ['admin-sekolah'], 'method' => 'kata_sandi', 'interview_access' => 'view'], ['Tugas' => 'Admin Sekolah', 'Cara masuk' => 'Kata sandi', 'Akses wawancara' => 'Boleh melihat hasil wawancara']],
    'a choice' => ['setting', 'school.timezone', ['school.timezone' => 'Asia/Jakarta'], ['Zona waktu' => 'WIB (Jakarta)']],
    'a list' => ['setting', 'site.menu', ['site.menu' => ['jadwal', 'panduan']], ['Halaman di menu situs' => 'Jadwal | Panduan']],
    'quick choices' => ['setting', 'asisten.quick_choices', ['asisten.quick_choices' => [['id' => 'bawaan-jadwal', 'kind' => 'page', 'label' => ['id' => 'Lihat jadwal', 'en' => null, 'ar' => null], 'page' => 'jadwal', 'answer' => null]]], ['Pilihan cepat Tanya Asisten' => 'Saat ditekan: Buka halaman · Halaman: Jadwal · Tulisan: Indonesia: Lihat jadwal']],
    'nested data' => ['setting', 'site.footer_links', ['site.footer_links' => [['label' => ['id' => 'Peta', 'en' => 'Map'], 'url' => 'https://contoh.test']]], ['Tautan di kaki halaman' => 'Alamat tautan: https://contoh.test · Tulisan: Inggris: Map, Indonesia: Peta']],
]);

it('names the applicant, the system and the support team', function (): void {
    foreach (['guest' => 'Pendaftar', 'console' => 'Sistem', 'platform_user' => 'Tim dukungan'] as $type => $label) {
        school('a')->makeCurrent();
        DB::connection('tenant')->table('audit_logs')->insert([
            'event' => 'updated', 'auditable_type' => 'thing', 'auditable_id' => '1', 'actor_type' => $type,
            'actor_id' => '7', 'actor_name' => 'Nama Asli Dukungan', 'created_at' => now(),
        ]);

        $response = $this->actingAs($this->admin, 'web')->get(RIWAYAT_PERUBAHAN_URL);
        expect(riwayatProps($response)['entries']['data'][0]['actor'])->toBe($label);
        $response->assertDontSee('Nama Asli Dukungan');
    }
});

it('hides secrets and masked values on the server', function (): void {
    $id = riwayatRow(User::class, $this->admin->id,
        ['password' => 'diubah', 'two_factor_secret' => 'RAHASIA-BOCOR', 'name' => 'Lama'],
        ['password' => 'diubah', 'two_factor_secret' => 'RAHASIA-BOCOR-2', 'name' => 'Baru'],
    );

    $response = $this->actingAs($this->admin, 'web')->get(RIWAYAT_PERUBAHAN_URL.'?catatan='.$id)->assertDontSee('RAHASIA-BOCOR');

    expect(riwayatChanges(riwayatProps($response)['opened']))->toEqual([
        'Kata sandi' => ['disembunyikan', 'disembunyikan'],
        'Kode keamanan tambahan' => ['disembunyikan', 'disembunyikan'],
        'Nama' => ['Lama', 'Baru'],
    ]);
});

it('shows identity numbers only to staff who may open applicants', function (): void {
    $student = Applicants::student();
    $id = riwayatRow(Student::class, $student->id, ['nik' => '3300000000000009', 'nisn' => null], ['nik' => 'diubah', 'nisn' => '0140000009']);

    $allowed = riwayatProps($this->actingAs($this->admin, 'web')->get(RIWAYAT_PERUBAHAN_URL.'?catatan='.$id))['opened'];
    expect(riwayatChanges($allowed))->toBe(['NIK' => ['3300000000000009', 'disembunyikan'], 'NISN' => ['', '0140000009']]);

    school('a')->makeCurrent();
    $reader = StaffAccounts::make(permissions: ['audit.view']);
    $response = $this->actingAs($reader, 'web')->get(RIWAYAT_PERUBAHAN_URL.'?catatan='.$id)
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
        $response = $this->get(RIWAYAT_PERUBAHAN_URL.'?catatan='.$id);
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
        $labels = array_column(riwayatProps($this->actingAs($this->admin, 'web')->get(RIWAYAT_PERUBAHAN_URL.'?catatan='.$id))['opened']['changes'], 'label');

        if (in_array('Isian lain', $labels, true)) {
            $missing[] = $record::class;
        }
    }

    expect($missing)->toBe([]);
});

it('does not break on an entry that does not exist', function (string $id): void {
    $props = riwayatProps($this->actingAs($this->admin, 'web')->get(RIWAYAT_PERUBAHAN_URL.'?catatan='.$id));

    expect($props['opened'])->toBeNull();
})->with(['99999999', 'abc', '0']);

it('reads test rooms, sessions, holidays and seats like the rest', function (): void {
    $registration = Applicants::registration();
    $room = TestRoom::factory()->create(['name' => 'Ruang Contoh']);
    $first = TestSession::factory()->create(['room_id' => $room->id, 'test_date' => '2027-02-15', 'starts_at' => '08:00', 'ends_at' => '09:30', 'label' => 'Sesi pagi']);
    $second = TestSession::factory()->create(['room_id' => $room->id, 'test_date' => '2027-02-16', 'starts_at' => '10:00', 'ends_at' => '11:30']);
    $holiday = TestHoliday::query()->create(['date' => '2027-02-17', 'note' => 'Rapat']);
    $holiday->delete();
    $removed = (int) AuditLog::query()->max('id');
    $made = (int) AuditLog::query()->where('auditable_type', TestSession::class)->where('auditable_id', $first->id)->max('id');
    $moved = riwayatRow(Registration::class, $registration->id,
        ['session_id' => $first->id, 'seat_number' => 3, 'status' => 'pending'],
        ['session_id' => $second->id, 'seat_number' => 1, 'status' => 'rescheduled'], AuditEvent::TestMoved);
    $many = riwayatRow(TestSession::class, null, null, [
        'count' => 4, 'seats' => 80, 'date_from' => '2027-02-15', 'date_to' => '2027-02-20', 'weekdays' => [1, 7],
        'slots' => ['08:00–09:30'], 'rooms' => ['Ruang Contoh'], 'wave_id' => null, 'skipped' => 2,
    ], AuditEvent::SessionsGenerated);
    $this->actingAs($this->admin, 'web');
    $open = fn (int $id): array => riwayatProps($this->get(RIWAYAT_PERUBAHAN_URL.'?catatan='.$id))['opened'];

    expect($open($removed))->toMatchArray(['kind' => 'Hari libur tes', 'subject' => '17 Februari 2027', 'eventLabel' => 'Dihapus'])
        ->and($open($made))->toMatchArray(['kind' => 'Sesi tes', 'subject' => '15 Februari 2027, 08.00 (Ruang Contoh)'])
        ->and(riwayatChanges($open($made)))->toMatchArray([
            'Ruang' => [null, 'Ruang Contoh'],
            'Tanggal tes' => [null, '15 Februari 2027'],
            'Jam mulai' => [null, '08.00'],
            'Nama sesi' => [null, 'Sesi pagi'],
        ])->not->toHaveKey('Isian lain')
        ->and($open($moved)['eventLabel'])->toBe('Jadwal tes dipindah')
        ->and(riwayatChanges($open($moved)))->toEqual([
            'Sesi tes' => ['15 Februari 2027, 08.00 (Ruang Contoh)', '16 Februari 2027, 10.00 (Ruang Contoh)'],
            'Nomor kursi' => ['3', '1'],
            'Status' => ['Belum tes', 'Dijadwalkan ulang'],
        ])
        ->and(riwayatChanges($open($many)))->toEqual([
            'Jumlah sesi' => [null, '4'],
            'Jumlah kursi' => [null, '80'],
            'Dari tanggal' => [null, '15 Februari 2027'],
            'Sampai tanggal' => [null, '20 Februari 2027'],
            'Hari' => [null, 'Senin | Minggu'],
            'Jam' => [null, '08.00–09.30'],
            'Ruang' => [null, 'Ruang Contoh'],
            'Jadwal yang dilewati' => [null, '2'],
        ]);
});

it('names every audited event', function (AuditEvent $event): void {
    foreach (['id', 'en', 'ar'] as $locale) {
        expect(trans('Riwayat.events.'.$event->value, [], $locale))->not->toStartWith('Riwayat.');
    }
})->with(AuditEvent::cases());
