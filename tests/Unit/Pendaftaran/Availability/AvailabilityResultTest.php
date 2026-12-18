<?php

declare(strict_types=1);

use App\Modules\Pendaftaran\Availability\AvailabilityResult;
use App\Modules\Pendaftaran\Availability\ClosedReason;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\RegistrationWave;
use Carbon\CarbonImmutable;

it('carries the year and wave when open', function (): void {
    $year = new AcademicYear;
    $wave = new RegistrationWave;
    $result = AvailabilityResult::open($year, $wave);

    expect($result->open)->toBeTrue()
        ->and($result->reason)->toBeNull()
        ->and($result->academicYear)->toBe($year)
        ->and($result->wave)->toBe($wave)
        ->and($result->nextOpeningMessage())->toBeNull();
});

it('uses the reason\'s text unless a message is given', function (): void {
    app()->setLocale('id');

    expect(AvailabilityResult::closed(ClosedReason::WaveFull)->message)->toBe('Kuota gelombang ini sudah penuh.')
        ->and(AvailabilityResult::closed(ClosedReason::Gate, message: 'Teks gerbang')->message)->toBe('Teks gerbang');
});

it('words the next opening in the school\'s zone and the current language', function (string $locale, string $zone, string $expected): void {
    app()->setLocale($locale);
    $next = CarbonImmutable::parse('2027-07-01 08:30', $zone);

    expect(AvailabilityResult::closed(ClosedReason::NoOpenWave, $next)->nextOpeningMessage())->toBe($expected);
})->with([
    'Indonesian, WIB' => ['id', 'Asia/Jakarta', 'Pendaftaran berikutnya dibuka 1 Juli 2027 pukul 08.30 WIB.'],
    'Indonesian, WITA' => ['id', 'Asia/Makassar', 'Pendaftaran berikutnya dibuka 1 Juli 2027 pukul 08.30 WITA.'],
    'English, WIT' => ['en', 'Asia/Jayapura', 'The next registration period opens on 1 July 2027 at 08.30 WIT.'],
]);

it('words the next opening in Arabic', function (): void {
    app()->setLocale('ar');
    $message = AvailabilityResult::closed(ClosedReason::NoOpenWave, CarbonImmutable::parse('2027-07-01 08:30', 'Asia/Jakarta'))
        ->nextOpeningMessage();

    expect($message)->toStartWith('تُفتح')->toContain('08.30')->toContain('WIB');
});
