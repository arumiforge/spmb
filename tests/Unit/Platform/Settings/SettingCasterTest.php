<?php

declare(strict_types=1);

use App\Platform\Settings\Contracts\SettingDefinition;
use App\Platform\Settings\Contracts\SettingScope;
use App\Platform\Settings\Contracts\SettingType;
use App\Platform\Settings\Exceptions\InvalidEnvironmentSetting;
use App\Platform\Settings\SettingCaster;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

function settingDefinition(SettingType $type, mixed $default = 'x', array $choices = [], array|string|null $rules = null): SettingDefinition
{
    return new SettingDefinition(
        key: 'test.setting',
        type: $type,
        scope: SettingScope::School,
        default: $default,
        permission: 'pengaturan.sekolah',
        choices: $choices,
        rules: $rules,
        label: 'Contoh',
    );
}

/**
 * The first validation message for the setting, or null when the value is valid.
 */
function settingError(SettingDefinition $definition, mixed $input): ?string
{
    try {
        resolve(SettingCaster::class)->validate($definition, $input);
    } catch (ValidationException $exception) {
        return $exception->errors()[$definition->key][0] ?? null;
    }

    return null;
}

function castSetting(SettingDefinition $definition, mixed $input): mixed
{
    $caster = resolve(SettingCaster::class);

    return $caster->cast($definition, $caster->validate($definition, $input));
}

it('casts and validates every type', function (SettingType $type, mixed $input, mixed $expected, mixed $invalid, string $message, array $choices = []): void {
    $definition = settingDefinition($type, choices: $choices);

    expect(castSetting($definition, $input))->toEqual($expected)
        ->and(settingError($definition, $invalid))->toBe($message);
})->with([
    'string' => [SettingType::String, '  Halo  ', 'Halo', str_repeat('a', 256), 'Contoh paling banyak 255 karakter.'],
    'text' => [SettingType::Text, "Baris 1\nBaris 2", "Baris 1\nBaris 2", ['a'], 'Contoh harus berupa teks.'],
    'secret' => [SettingType::Secret, 'rahasia-123', 'rahasia-123', ['a'], 'Contoh harus berupa teks.'],
    'integer' => [SettingType::Integer, '42', 42, '4,5', 'Contoh harus berupa angka bulat.'],
    'boolean' => [SettingType::Boolean, 'on', true, 'mungkin', 'Contoh harus berupa pilihan ya atau tidak.'],
    'date' => [SettingType::Date, '2027-07-01', CarbonImmutable::createFromFormat('!Y-m-d', '2027-07-01'), '01/07/2027', 'Contoh harus berupa tanggal yang benar.'],
    'time' => [SettingType::Time, '07:30', '07:30', '7 pagi', 'Contoh harus berupa jam yang benar, contoh 07:30.'],
    'email' => [SettingType::Email, 'info@contoh.id', 'info@contoh.id', 'bukan email', 'Contoh harus berupa alamat email yang benar, contoh nama@contoh.id.'],
    'url' => [SettingType::Url, 'https://contoh.id/peta', 'https://contoh.id/peta', 'ftp://contoh.id', 'Contoh harus berupa alamat web lengkap yang diawali https://.'],
    'phone' => [SettingType::Phone, '+62 812-3456-7890', '+62 812-3456-7890', '0812abc', 'Contoh harus berupa nomor telepon yang benar, contoh 081234567890.'],
    'color' => [SettingType::Color, '#AABBCC', '#aabbcc', 'biru', 'Contoh harus berupa kode warna, contoh #2563eb.'],
    'choice' => [SettingType::Choice, 'b', 'b', 'c', 'Pilihan Contoh tidak tersedia.', ['a', 'b']],
    'list' => [SettingType::List, [' a ', 'b'], ['a', 'b'], ['a', 'c'], 'Pilihan Contoh tidak tersedia.', ['a', 'b']],
    'integer list' => [SettingType::IntegerList, ['30', 7], [30, 7], ['tujuh'], 'Contoh harus berupa angka bulat.'],
    'json' => [SettingType::Json, [['label' => 'A']], [['label' => 'A']], 'teks', 'Contoh harus berupa daftar.'],
    'translated' => [SettingType::Translated, ['id' => 'Selamat datang', 'en' => 'Welcome'], ['id' => 'Selamat datang', 'en' => 'Welcome'], ['en' => 'Welcome'], 'Teks bahasa Indonesia untuk Contoh wajib diisi.'],
]);

it('stores date and time values in UTC', function (): void {
    $definition = settingDefinition(SettingType::DateTime);
    $caster = resolve(SettingCaster::class);

    $stored = $caster->validate($definition, CarbonImmutable::parse('2027-07-01 08:00', 'Asia/Jakarta'));

    expect($stored)->toBe('2027-07-01T01:00:00Z')
        ->and($caster->cast($definition, $stored)?->equalTo(CarbonImmutable::parse('2027-07-01T01:00:00Z')))->toBeTrue()
        ->and(settingError($definition, 'kapan-kapan'))->toBe('Contoh harus berupa tanggal dan jam yang benar.');
});

it('turns plain text into Indonesian translated text', function (): void {
    expect(castSetting(settingDefinition(SettingType::Translated), 'Halo'))->toBe(['id' => 'Halo']);
});

it('applies extra rules of the definition', function (): void {
    $definition = settingDefinition(SettingType::Integer, rules: ['min:5', 'max:240']);

    expect(settingError($definition, 4))->toBe('Contoh paling kecil 5.')
        ->and(settingError($definition, 241))->toBe('Contoh paling besar 240.')
        ->and(castSetting($definition, 30))->toBe(30);
});

it('accepts empty values only when the default is empty', function (): void {
    expect(resolve(SettingCaster::class)->validate(settingDefinition(SettingType::String, default: null), '  '))->toBeNull()
        ->and(settingError(settingDefinition(SettingType::String, default: 'Umum'), ''))->toBe('Contoh wajib diisi.');
});

it('reads values from environment variables', function (): void {
    $caster = resolve(SettingCaster::class);

    expect($caster->fromEnvironment(settingDefinition(SettingType::Boolean), 'X', true))->toBeTrue()
        ->and($caster->fromEnvironment(settingDefinition(SettingType::Integer), 'X', '587'))->toBe(587)
        ->and($caster->fromEnvironment(settingDefinition(SettingType::IntegerList), 'X', '30, 7,1'))->toBe([30, 7, 1])
        ->and($caster->fromEnvironment(settingDefinition(SettingType::Json), 'X', '[{"a":1}]'))->toBe([['a' => 1]]);
});

it('explains a wrong environment variable to the server admin', function (): void {
    resolve(SettingCaster::class)->fromEnvironment(settingDefinition(SettingType::Integer), 'MAIL_PORT', 'abc');
})->throws(InvalidEnvironmentSetting::class, 'MAIL_PORT');

it('rejects invalid JSON from an environment variable', function (): void {
    resolve(SettingCaster::class)->fromEnvironment(settingDefinition(SettingType::Json), 'AI_PROVIDERS', '{oops');
})->throws(InvalidEnvironmentSetting::class);
