<?php

declare(strict_types=1);

use App\Modules\Pengaturan\Actions\DeleteListItem;
use App\Modules\Pengaturan\Actions\SaveRegistrationWave;
use App\Modules\Pengaturan\Actions\SetListItemActive;
use App\Modules\Pengaturan\Data\RegistrationWaveData;
use App\Modules\Pengaturan\Enums\QuotaMode;
use App\Modules\Pengaturan\Enums\WaveStatus;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\RegistrationWave;
use Illuminate\Support\Facades\Date;
use Illuminate\Validation\ValidationException;

/**
 * Registration waves (R8 data layer, D-121, D-224): school-local times stored as UTC, number and overlap rules,
 * quota modes, derived status, switching on and delete refusals.
 */
beforeEach(function (): void {
    school('a');
    $this->year = AcademicYear::factory()->create();
});

/** @return array<string, mixed> */
function waveForm(int $yearId, array $overrides = []): array
{
    return [
        'academic_year_id' => $yearId,
        'number' => 1,
        'name' => 'Gelombang 1',
        'opens_at' => '2031-01-10T08:00',
        'closes_at' => '2031-02-10T16:00',
        'quota' => null,
        'quota_mode' => 'none',
        ...$overrides,
    ];
}

/** @return array<string, list<string>> */
function waveErrors(array $data, ?RegistrationWave $current = null): array
{
    try {
        resolve(SaveRegistrationWave::class)->handle($data, $current);
    } catch (ValidationException $exception) {
        return $exception->errors();
    }

    return [];
}

it('stores school-local times as UTC in a non-Jakarta time zone and gives them back local', function (): void {
    schoolSetting('a', 'school.timezone', 'Asia/Jayapura');

    $wave = resolve(SaveRegistrationWave::class)->handle(waveForm($this->year->id, [
        'opens_at' => '2031-01-10 08:00',
        'announcement_at' => '2031-02-20T09:30',
    ]));

    expect($wave->opens_at->utc()->format('Y-m-d H:i'))->toBe('2031-01-09 23:00')
        ->and($wave->closes_at->utc()->format('Y-m-d H:i'))->toBe('2031-02-10 07:00')
        ->and($wave->announcement_at?->utc()->format('Y-m-d H:i'))->toBe('2031-02-20 00:30');

    $data = RegistrationWaveData::fromModel($wave->refresh());

    expect($data->opensAt)->toBe('2031-01-10T08:00')
        ->and($data->closesAt)->toBe('2031-02-10T16:00')
        ->and($data->announcementAt)->toBe('2031-02-20T09:30')
        ->and($data->reregistrationStartsAt)->toBeNull()
        ->and($data->quotaMode)->toBe('none');
});

it('refuses bad numbers, times and quotas with friendly messages', function (array $override, string $field, string $message): void {
    expect(waveErrors(waveForm($this->year->id, $override))[$field][0] ?? null)->toBe($message);
})->with([
    'number 0' => [['number' => 0], 'number', 'Nomor gelombang berupa satu angka, 1 sampai 9.'],
    'number 10' => [['number' => 10], 'number', 'Nomor gelombang berupa satu angka, 1 sampai 9.'],
    'bad time' => [['opens_at' => '10/01/2031'], 'opens_at', 'Tulis waktu buka lengkap dengan tanggal dan jam.'],
    'date only' => [['closes_at' => '2031-02-10'], 'closes_at', 'Tulis waktu tutup lengkap dengan tanggal dan jam.'],
    'closes before opens' => [['closes_at' => '2031-01-10T08:00'], 'closes_at', 'Waktu tutup harus setelah waktu buka.'],
    'quota needed to close' => [['quota_mode' => 'close'], 'quota', 'Isi kuota dulu kalau pendaftaran ditutup saat kuota penuh.'],
    'online quota needed' => [['quota_mode' => 'online_limit', 'quota' => 100], 'online_quota', 'Isi kuota online dulu.'],
    'online quota without limit' => [['quota' => 100, 'online_quota' => 50], 'online_quota', 'Kuota online hanya dipakai kalau pendaftaran online dibatasi.'],
    'online quota above quota' => [['quota_mode' => 'online_limit', 'quota' => 100, 'online_quota' => 150], 'online_quota', 'Kuota online tidak boleh lebih dari kuota.'],
    'zero quota' => [['quota' => 0], 'quota', 'Kuota harus angka bulat, paling sedikit 1.'],
    'unknown quota mode' => [['quota_mode' => 'full'], 'quota_mode', 'Pilihan aturan kuota tidak dikenali.'],
    'reregistration order' => [['reregistration_starts_at' => '2031-03-02T08:00', 'reregistration_ends_at' => '2031-03-01T08:00'], 'reregistration_ends_at', 'Waktu akhir daftar ulang harus setelah waktu mulainya.'],
]);

it('stores the online quota only with the online limit', function (): void {
    $wave = resolve(SaveRegistrationWave::class)->handle(waveForm($this->year->id, ['quota_mode' => 'online_limit', 'quota' => 100, 'online_quota' => 60]));

    expect($wave->quota_mode)->toBe(QuotaMode::OnlineLimit)->and($wave->online_quota)->toBe(60);

    $wave = resolve(SaveRegistrationWave::class)->handle(waveForm($this->year->id, ['quota_mode' => 'close', 'quota' => 100]), $wave);

    expect($wave->online_quota)->toBeNull();
});

it('keeps the wave number unique per year', function (): void {
    $first = resolve(SaveRegistrationWave::class)->handle(waveForm($this->year->id));
    $other = AcademicYear::factory()->create();

    expect(waveErrors(waveForm($this->year->id, ['opens_at' => '2031-03-01T08:00', 'closes_at' => '2031-03-10T08:00']))['number'][0] ?? null)
        ->toBe('Gelombang 1 sudah ada di tahun ajaran ini.')
        ->and(waveErrors(waveForm($other->id)))->toBe([])
        ->and(waveErrors(waveForm($this->year->id, ['name' => 'Gelombang Pertama']), $first))->toBe([]);
});

it('refuses an active wave that overlaps another active wave of the same year', function (): void {
    resolve(SaveRegistrationWave::class)->handle(waveForm($this->year->id));

    $second = ['number' => 2, 'name' => 'Gelombang 2', 'opens_at' => '2031-02-10T16:00', 'closes_at' => '2031-03-10T16:00'];

    expect(waveErrors(waveForm($this->year->id, $second))['opens_at'][0] ?? null)
        ->toBe('Waktunya bertabrakan dengan Gelombang 1. Atur supaya tidak bertabrakan.')
        ->and(waveErrors(waveForm($this->year->id, [...$second, 'is_active' => false])))->toBe([])
        ->and(waveErrors(waveForm($this->year->id, [...$second, 'number' => 3, 'opens_at' => '2031-02-10T16:01'])))->toBe([]);
});

it('refuses to switch on a wave that would overlap', function (): void {
    RegistrationWave::factory()->for($this->year)->between('2031-01-01 00:00:00', '2031-01-31 00:00:00')->create();
    $off = RegistrationWave::factory()->for($this->year)->number(2)->between('2031-01-15 00:00:00', '2031-02-15 00:00:00')->create(['is_active' => false]);

    try {
        resolve(SetListItemActive::class)->handle($off, true);
        $message = null;
    } catch (ValidationException $exception) {
        $message = $exception->errors()['row'][0] ?? null;
    }

    expect($message)->toBe('Waktunya bertabrakan dengan Gelombang 1. Atur supaya tidak bertabrakan.')
        ->and($off->refresh()->is_active)->toBeFalse();
});

it('derives the wave status from the times', function (string $now, bool $active, bool $full, WaveStatus $status): void {
    $wave = RegistrationWave::factory()->for($this->year)->between('2031-01-10 00:00:00', '2031-02-10 00:00:00')->create([
        'is_active' => $active,
        'announcement_at' => '2031-02-20 00:00:00',
    ]);

    expect($wave->status(Date::parse($now), $full))->toBe($status);
})->with([
    'before' => ['2031-01-09 23:59:00', true, false, WaveStatus::NotOpen],
    'open' => ['2031-01-20 00:00:00', true, false, WaveStatus::Open],
    'switched off' => ['2031-01-20 00:00:00', false, false, WaveStatus::Closed],
    'full' => ['2031-01-20 00:00:00', true, true, WaveStatus::Closed],
    'after, before announcement' => ['2031-02-15 00:00:00', true, false, WaveStatus::Closed],
    'after announcement' => ['2031-02-21 00:00:00', true, false, WaveStatus::Finished],
]);

it('deletes a wave nothing uses softly and frees its number', function (): void {
    $wave = RegistrationWave::factory()->for($this->year)->create();

    resolve(DeleteListItem::class)->handle($wave);

    expect($wave->refresh()->trashed())->toBeTrue()
        ->and(RegistrationWave::query()->count())->toBe(0);

    $again = resolve(SaveRegistrationWave::class)->handle(waveForm($this->year->id));

    expect($again->number)->toBe(1);
});
