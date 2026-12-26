<?php

declare(strict_types=1);

use App\Modules\Asisten\Answers\Assistant;
use App\Modules\Asisten\Answers\TextNormaliser;

/** Words, keys and masking of Tanya Asisten (D-110). */
it('drops common words and maps synonyms in three languages', function (string $text, array $words): void {
    expect(TextNormaliser::words($text))->toBe($words);
})->with([
    ['Berapa biayanya, Bu?', ['biaya']],
    ['Kapan pendaftaran dibuka?', ['jadwal', 'daftar', 'jadwal']],
    ['How much is the FEE?', ['biaya']],
    ['متى يبدأ التسجيل؟', ['jadwal', 'jadwal', 'daftar']],
    ['Syarat dan dokumen', ['syarat', 'berkas']],
    ['École!', ['ecole']],
    ['Halo, assalamualaikum', []],
]);

it('groups the same question in other words', function (): void {
    expect(TextNormaliser::key('Kapan pendaftaran dibuka?'))->toBe(TextNormaliser::key('pendaftaran dibuka kapan ya'));
});

it('masks long numbers and e-mail addresses only', function (): void {
    [$text, $hidden] = TextNormaliser::maskPersonalData('NIK anak saya 3319 0123 4567 8901, HP 0812-3456-7890, email ibu@contoh.id');

    expect($hidden)->toBeTrue()
        ->and($text)->not->toContain('3319')->not->toContain('0812')->not->toContain('ibu@contoh.id')
        ->and($text)->toContain('[####]')->toContain('[email]')
        ->and(TextNormaliser::maskPersonalData('Kapan tes tanggal 12 Januari 2027?'))->toBe(['Kapan tes tanggal 12 Januari 2027?', false]);
});

it('keeps only links into the own website in an AI answer', function (): void {
    expect(Assistant::clean('Buka [Jadwal](/jadwal), [ini](https://jahat.example/x), [itu](//jahat.example), [js](javascript:alert) ![g](https://x.example/a.png) <b>ya</b> [[TANYA_PANITIA]]'))
        ->toBe('Buka [Jadwal](/jadwal), ini, itu, js g ya');
});
