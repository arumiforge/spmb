<?php

declare(strict_types=1);

use App\Modules\Pendaftaran\Form\AnswerNormaliser;
use App\Modules\Pendaftaran\Form\FormField;
use App\Modules\Pengaturan\Enums\FieldMode;
use App\Modules\Pengaturan\Enums\FieldType;

/**
 * Cleaning of public form answers before the rules run (D-228): digits only for NIK/NISN/KK, `08…` phones, single
 * spaces in names, typed numbers and yes/no.
 */
it('cleans each answer by its type', function (FieldType $type, mixed $given, mixed $expected): void {
    expect(AnswerNormaliser::value($type, $given))->toBe($expected);
})->with([
    'name' => [FieldType::Text, "  Siti \t Aminah  ", 'Siti Aminah'],
    'empty' => [FieldType::Text, '   ', null],
    'long text keeps lines' => [FieldType::LongText, " Juara 1\r\nJuara 2 ", "Juara 1\nJuara 2"],
    'nik' => [FieldType::Digits, '3301.0101-0101 0001', '3301010101010001'],
    'phone +62' => [FieldType::Phone, '+62 812-3456-7890', '081234567890'],
    'phone 62' => [FieldType::Phone, '6281234567890', '081234567890'],
    'phone 08' => [FieldType::Phone, '0812 3456 7890', '081234567890'],
    'email' => [FieldType::Email, ' Nama@Contoh.COM ', 'nama@contoh.com'],
    'number' => [FieldType::Number, '3', 3],
    'year' => [FieldType::Year, '2026', 2026],
    'yes' => [FieldType::YesNo, 'ya', true],
    'no' => [FieldType::YesNo, '0', false],
]);

it('keeps only the given fields and their companions', function (): void {
    $fields = [
        new FormField('full_name', FieldType::Text, FieldMode::Required, false, ['id' => 'Nama']),
        new FormField('regency', FieldType::Region, FieldMode::Optional, false, ['id' => 'Kabupaten']),
        new FormField('origin_school_name', FieldType::School, FieldMode::Required, false, ['id' => 'Sekolah asal']),
    ];

    expect(AnswerNormaliser::normalise($fields, [
        'full_name' => ' Siti ',
        'regency' => 'Kota Contoh',
        'regency_code' => '33.19',
        'origin_school_name' => 'SD Contoh',
        'origin_school_npsn' => '2031 1234',
        'origin_school_reference_id' => '15',
        'income' => '5000000',
    ]))->toBe([
        'full_name' => 'Siti',
        'regency' => 'Kota Contoh',
        'regency_code' => '33.19',
        'origin_school_name' => 'SD Contoh',
        'origin_school_reference_id' => 15,
        'origin_school_npsn' => '20311234',
    ]);
});
