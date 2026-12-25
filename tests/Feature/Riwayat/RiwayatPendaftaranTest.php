<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Models\RegistrationHistory;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Applicants;
use Tests\Support\StaffAccounts;

require_once __DIR__.'/Support.php';

const RIWAYAT_PENDAFTARAN_URL = RIWAYAT_PERUBAHAN_URL.'/pendaftaran';

/**
 * @param  array<string, mixed>  $values
 */
function riwayatStep(Registration $registration, string $area, ?string $from, ?string $to, array $values = []): void
{
    RegistrationHistory::query()->create([
        'registration_id' => $registration->id, 'area' => $area, 'from_value' => $from, 'to_value' => $to,
        'reason' => null, 'changed_by' => null, ...$values,
    ]);
}

beforeEach(function (): void {
    school('a')->makeCurrent();
    $this->admin = StaffAccounts::make(SchoolRole::AdminSekolah, attributes: ['name' => 'Bu Petugas Contoh']);
    $this->siti = Applicants::registration(['full_name' => 'Siti Riwayat']);
    $this->budi = Applicants::registration(['full_name' => 'Budi Riwayat'], wave: $this->siti->wave, classType: $this->siti->classType);
    DB::connection('tenant')->statement('truncate registration_history');
});

it('lists the steps of all registrations in plain words', function (): void {
    riwayatStep($this->siti, 'status', null, 'registered');
    riwayatStep($this->budi, 'class', 'Kelas Pendidikan Umum', 'Kelas Khusus', ['reason' => 'Permintaan orang tua', 'changed_by' => $this->admin->id]);

    $this->actingAs($this->admin, 'web')->get(RIWAYAT_PENDAFTARAN_URL)->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Riwayat/Pendaftaran')
        ->has('entries.data', 2)
        ->where('entries.data.0.name', 'Budi Riwayat')
        ->where('entries.data.0.area', 'Pindah kelas')
        ->where('entries.data.0.from', 'Kelas Pendidikan Umum')
        ->where('entries.data.0.to', 'Kelas Khusus')
        ->where('entries.data.0.reason', 'Permintaan orang tua')
        ->where('entries.data.0.actor', 'Bu Petugas Contoh')
        ->where('entries.data.0.url', fn (string $url): bool => str_ends_with($url, $this->budi->id.'?tab=riwayat'))
        ->where('entries.data.1.area', 'Status pendaftaran')
        ->where('entries.data.1.to', 'Terdaftar')
        ->where('entries.data.1.actor', 'Pendaftar atau sistem'));
});

it('filters by name, number, part, staff and dates', function (string $query, array $names): void {
    $this->travelTo('2027-02-01 16:30:00');
    riwayatStep($this->siti, 'status', null, 'registered');
    $this->travelTo('2027-02-01 17:30:00');
    riwayatStep($this->budi, 'wave', 'Satu', 'Dua', ['changed_by' => $this->admin->id]);

    $query = strtr($query, ['{admin}' => (string) $this->admin->id, '{number}' => $this->siti->registration_number]);
    $rows = riwayatProps($this->actingAs($this->admin, 'web')->get(RIWAYAT_PENDAFTARAN_URL.$query))['entries']['data'];

    expect(array_column($rows, 'name'))->toBe($names);
})->with([
    'name' => ['?q=siti', ['Siti Riwayat']],
    'number' => ['?q={number}', ['Siti Riwayat']],
    'part' => ['?filter[bagian]=wave', ['Budi Riwayat']],
    'staff' => ['?filter[petugas]={admin}', ['Budi Riwayat']],
    'applicant or system' => ['?filter[petugas]=sistem', ['Siti Riwayat']],
    'until' => ['?filter[sampai]=2027-02-01', ['Siti Riwayat']],
    'from' => ['?filter[dari]=2027-02-02', ['Budi Riwayat']],
    'unknown values' => ['?filter[bagian]=x&filter[petugas]=x&filter[dari]=x', ['Budi Riwayat', 'Siti Riwayat']],
]);

it('links only for staff who may open applicants and only while the registration exists', function (): void {
    riwayatStep($this->siti, 'status', null, 'registered', ['reason' => 'NIK 3300000000000001 salah']);
    riwayatStep($this->budi, 'deleted', 'registered', null);
    $this->budi->delete();

    $rows = riwayatProps($this->actingAs($this->admin, 'web')->get(RIWAYAT_PENDAFTARAN_URL))['entries']['data'];
    expect($rows[0]['deleted'])->toBeTrue()->and($rows[0]['url'])->toBeNull()
        ->and($rows[1]['url'])->not->toBeNull()->and($rows[1]['reason'])->toContain('3300000000000001');

    school('a')->makeCurrent();
    $reader = StaffAccounts::make(permissions: ['audit.view']);
    $response = $this->actingAs($reader, 'web')->get(RIWAYAT_PENDAFTARAN_URL)->assertDontSee('3300000000000001');
    expect(array_column(riwayatProps($response)['entries']['data'], 'url'))->toBe([null, null]);
});

it('never shows family economy data (D-126)', function (): void {
    riwayatStep($this->siti, 'data_guardians', 'Penghasilan BOCOR-1', 'Pekerjaan BOCOR-2', ['reason' => 'Penghasilan orang tua BOCOR-3']);
    riwayatStep($this->siti, 'status', null, 'registered', ['reason' => 'Tanggungan BOCOR-4']);
    riwayatStep($this->siti, 'income', 'BOCOR-5', 'BOCOR-6');

    $response = $this->actingAs($this->admin, 'web')->get(RIWAYAT_PENDAFTARAN_URL);
    $props = riwayatProps($response);

    expect((string) $response->getContent())->not->toContain('BOCOR')
        ->and($props['entries']['meta']['total'])->toBe(2)
        ->and(json_encode($props))->not->toMatch('/penghasilan|pekerjaan|tanggungan|income/i');
});

it('pages on the server without a query per row', function (): void {
    foreach (range(1, 60) as $index) {
        riwayatStep($index % 2 === 0 ? $this->siti : $this->budi, 'berkas', null, 'kk:accepted', ['changed_by' => $this->admin->id]);
    }

    $this->actingAs($this->admin, 'web')->get(RIWAYAT_PENDAFTARAN_URL)->assertOk();
    $few = riwayatQueries(fn () => $this->get(RIWAYAT_PENDAFTARAN_URL.'?per_page=25')->assertOk());
    $many = riwayatQueries(fn () => $this->get(RIWAYAT_PENDAFTARAN_URL.'?per_page=50')->assertOk());

    expect($many)->toBe($few)
        ->and(riwayatProps($this->get(RIWAYAT_PENDAFTARAN_URL.'?per_page=50&page=2'))['entries']['data'])->toHaveCount(10);
});
