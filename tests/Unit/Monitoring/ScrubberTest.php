<?php

declare(strict_types=1);

use App\Monitoring\Scrubber;

/**
 * The scrubber behind every Sentry event and breadcrumb (D-222): identity numbers, contact details, addresses,
 * tokens, query strings and form contents never leave the server.
 */
it('removes identity numbers, phone numbers, emails and addresses from text', function (string $text, string $expected): void {
    expect(Scrubber::text($text))->toBe($expected);
})->with([
    'NIK and NISN' => [
        'Data pendaftar dengan NIK 3319014501100002 dan NISN 0101234567 gagal disimpan',
        'Data pendaftar dengan NIK [number] dan NISN [number] gagal disimpan',
    ],
    'KK' => ['Nomor KK 3319010101010001 tidak cocok', 'Nomor KK [number] tidak cocok'],
    'mobile numbers' => [
        'Hubungi 0812-3456-7890, +62 812 3456 7890 atau 6281234567890',
        'Hubungi [phone], [phone] atau [phone]',
    ],
    'landline' => ['Telepon sekolah (0291) 432123', 'Telepon sekolah [phone]'],
    'email' => ['Email ke ortu.siti@gmail.com gagal terkirim', 'Email ke [email] gagal terkirim'],
    'IP addresses' => ['Permintaan dari 103.10.20.30 dan 2001:db8:0:1::1', 'Permintaan dari [ip] dan [ip]'],
    'bearer token' => ['Authorization: Bearer eyJhbGciOiJIUzI1NiJ9.abc.def', 'Authorization: Bearer [redacted]'],
    'query string' => [
        'GET https://satu.contoh.id/status?token=AbC123xyz456&nik=3319014501100002 gagal',
        'GET https://satu.contoh.id/status?[redacted] gagal',
    ],
    'random token' => ['Kode QR AbC123xyz456DEF789ghi012JKL tidak dikenal', 'Kode QR [token] tidak dikenal'],
]);

it('drops SQL and the values PostgreSQL repeats in its error details', function (): void {
    $message = 'SQLSTATE[23505]: Unique violation: 7 ERROR: duplicate key value violates unique constraint "pendaftar_nik_index_unique"'
        .' (Connection: tenant, SQL: insert into "pendaftar" ("nama", "nik_index") values (Siti Aminah, 9f2c))';

    expect(Scrubber::text($message))
        ->toContain('Unique violation')
        ->toContain('SQL: [redacted]')
        ->not->toContain('Siti Aminah')
        ->not->toContain('9f2c');

    expect(Scrubber::text("ERROR: duplicate key\nDETAIL:  Key (email)=(siti@contoh.id) already exists."))
        ->not->toContain('siti@contoh.id');
});

it('keeps only the path of a URL and hides numbers, ids and tokens in it', function (): void {
    expect(Scrubber::path('https://satu.contoh.id/pendaftar/3319014501100002/berkas?x=1#bagian'))
        ->toBe('https://satu.contoh.id/pendaftar/{number}/berkas')
        ->and(Scrubber::path('/verifikasi/550e8400-e29b-41d4-a716-446655440000/AbC123xyz456DEF789'))
        ->toBe('/verifikasi/{id}/{token}')
        ->and(Scrubber::path('/pendaftaran/formulir'))
        ->toBe('/pendaftaran/formulir');
});

it('redacts personal fields in keyed data and scrubs the rest', function (): void {
    expect(Scrubber::data([
        'nama_lengkap' => 'Siti Aminah',
        'nik' => '3319014501100002',
        'nisn' => '0101234567',
        'no_kk' => '3319010101010001',
        'alamat' => 'Jl. Mawar No. 5, Kudus',
        'phone_number' => '081234567890',
        'penghasilan_ayah' => 3500000,
        'password' => 'rahasia',
        'status' => 'ok',
        'attempts' => 3,
        'nested' => ['email' => 'siti@contoh.id', 'catatan' => 'hubungi 081234567890'],
    ]))->toBe([
        'nama_lengkap' => '[redacted]',
        'nik' => '[redacted]',
        'nisn' => '[redacted]',
        'no_kk' => '[redacted]',
        'alamat' => '[redacted]',
        'phone_number' => '[redacted]',
        'penghasilan_ayah' => '[redacted]',
        'password' => '[redacted]',
        'status' => 'ok',
        'attempts' => 3,
        'nested' => ['email' => '[redacted]', 'catatan' => 'hubungi [phone]'],
    ]);
});

it('redacts large numbers that may be identity numbers', function (): void {
    expect(Scrubber::data(['value' => 3319014501100002, 'count' => 42]))->toBe(['value' => '[redacted]', 'count' => 42]);
});
