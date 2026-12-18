<?php

declare(strict_types=1);

use App\Modules\Pengaturan\Support\NumberPattern;

/**
 * Registration number pattern (D-226): tokens, counters, previews and friendly errors.
 */
it('formats every token', function (string $format, string $expected): void {
    expect(NumberPattern::format($format, 2031, 2, 5, 7))->toBe($expected);
})->with([
    'full' => ['{YEAR}{G}{K}{0000}', '2031250007'],
    'with text' => ['REG-{YY}-{G}{K}-{000}', 'REG-31-25-007'],
    'letter counter' => ['{YEAR}/{NNN}', '2031/007'],
    'wide counter' => ['{000000}', '000007'],
]);

it('lets a counter grow past its width', function (): void {
    expect(NumberPattern::format('{YY}{00}', 2031, 1, 0, 123))->toBe('31123');
});

it('previews with example values', function (): void {
    expect(NumberPattern::preview('{YEAR}{G}{K}{0000}', 2031))->toBe('2031110001')
        ->and(NumberPattern::preview('{YEAR}-{000}'))->toBe(now()->format('Y').'-001');
});

it('accepts valid patterns', function (string $format): void {
    expect(NumberPattern::validate($format))->toBe([])
        ->and(NumberPattern::isValid($format))->toBeTrue();
})->with(['{YEAR}{G}{K}{0000}', 'PPDB/{YY}/{NNN}', '{00}']);

it('refuses invalid patterns with friendly messages', function (string $format, string $message): void {
    expect(NumberPattern::validate($format))->toContain($message)
        ->and(NumberPattern::isValid($format))->toBeFalse();
})->with([
    'no counter' => ['{YEAR}{G}', 'Tambahkan satu penghitung, misalnya {0000}, supaya setiap nomor berbeda.'],
    'two counters' => ['{000}-{000}', 'Pakai satu penghitung saja.'],
    'counter too short' => ['{YEAR}{0}', 'Penghitung harus berisi 2 sampai 6 angka, misalnya {0000}.'],
    'counter too long' => ['{0000000}', 'Penghitung harus berisi 2 sampai 6 angka, misalnya {0000}.'],
    'unknown token' => ['{TAHUN}{000}', 'Kode {TAHUN} tidak dikenali. Pakai {YEAR}, {YY}, {G}, {K} atau penghitung seperti {0000}.'],
    'stray brace' => ['{YEAR{000}', 'Tanda { dan } hanya dipakai untuk kode seperti {YEAR}. Periksa lagi pasangannya.'],
    'closing brace' => ['YEAR}{000}', 'Tanda { dan } hanya dipakai untuk kode seperti {YEAR}. Periksa lagi pasangannya.'],
    'too long' => [str_repeat('A', 58).'{000}', 'Nomor pendaftaran paling panjang 60 karakter.'],
]);

it('refuses to format an invalid pattern', function (): void {
    NumberPattern::format('{YEAR}', 2031, 1, 1, 1);
})->throws(InvalidArgumentException::class);

it('lists the tokens with labels', function (): void {
    $tokens = array_column(NumberPattern::tokens(), 'label', 'token');

    expect(array_keys($tokens))->toBe(['{YEAR}', '{YY}', '{G}', '{K}', '{0000}', '{NNN}'])
        ->and($tokens['{YEAR}'])->toBe('Tahun awal tahun ajaran, misalnya 2027');
});
