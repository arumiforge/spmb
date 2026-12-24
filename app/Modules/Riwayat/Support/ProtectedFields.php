<?php

declare(strict_types=1);

namespace App\Modules\Riwayat\Support;

/**
 * What Riwayat never sends to the browser (D-126, D-161, D-255, D-261), decided by the name of a field:
 *  - family economy data (income, occupation, education, dependants) is left out completely;
 *  - secrets (passwords, codes, tokens) only show that they are hidden, even if a value was stored by mistake;
 *  - identity numbers show for staff who may open applicants (`pendaftar.view`);
 *  - technical columns (indexes, paths, keys) are left out.
 */
final class ProtectedFields
{
    /** Indonesian and English names; PostgreSQL and PCRE both read this pattern. */
    public const string ECONOMIC = 'income|penghasilan|pendapatan|occupation|pekerjaan|education|pendidikan|dependant|dependent|tanggungan|economic|salary|gaji|profesi';

    private const string SECRET = '/password|secret|token|recovery|api_?key|credential|passkey/i';

    private const string IDENTITY = '/(^|[^a-z])(nik|nisn|kk|kk_number|no_kk)([^a-z]|$)/i';

    private const string TECHNICAL = '/(_bidx|_path|_reference_id|(village|district|regency|province)_code)$/';

    private const array TECHNICAL_KEYS = [
        'id', 'name_key', 'search_name', 'student_id', 'registration_id', 'card_id', 'urutan', 'created_at',
        'updated_at', 'deleted_at', 'remember_token', 'last_login_at', 'support_platform_user_id',
    ];

    /** Numbers as long as a NISN, NIK or KK inside free text. */
    private const string LONG_NUMBER = '/(?<!\d)(\d{16}|\d{10})(?!\d)/';

    public static function isEconomic(string $text): bool
    {
        return preg_match('/'.self::ECONOMIC.'/i', $text) === 1;
    }

    public static function isSecret(string $field): bool
    {
        return preg_match(self::SECRET, $field) === 1 && ! in_array($field, ['password_change_required'], true);
    }

    public static function isIdentity(string $field): bool
    {
        return preg_match(self::IDENTITY, $field) === 1;
    }

    public static function isTechnical(string $field): bool
    {
        return in_array($field, self::TECHNICAL_KEYS, true) || preg_match(self::TECHNICAL, $field) === 1;
    }

    public static function withoutLongNumbers(string $text): string
    {
        return (string) preg_replace(self::LONG_NUMBER, '…', $text);
    }
}
