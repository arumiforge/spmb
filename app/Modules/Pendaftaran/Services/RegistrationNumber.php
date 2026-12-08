<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Services;

use CodeIgniter\Database\BaseConnection;
use Modules\Pendaftaran\Exceptions\NumberSequenceFull;
use Throwable;

/**
 * Registration numbers (FR-REG-03, D-031, D-049, D-117): one sequence per academic year for every
 * class, method and wave, unique, never reused, never changed afterwards.
 *
 * Tokens: {YEAR} first year (2027), {YY} its last two digits, {G} the initial wave number, {K} the
 * initial class code, {NNN} the sequence with as many digits as N's (the older {000} works the same),
 * {ACAK} / {ACAK:n} n random characters. The first client uses {YY}{G}{K}{NNN} → 2711001.
 *
 * next() locks the counter row (SELECT … FOR UPDATE) of the scope "year:<academic_year_id>" (or "all"
 * when numbers never restart) inside the transaction that inserts the registration. When the sequence
 * would need more digits than the format has, it refuses with NumberSequenceFull.
 */
class RegistrationNumber
{
    public const DEFAULT_FORMAT = 'PMB-{YEAR}-{0000}';

    /**
     * Share of the sequence after which staff are warned (D-117).
     */
    public const WARNING_SHARE = 0.9;

    /**
     * Allowed format: letters, digits, - / . _ and the tokens.
     */
    private const FORMAT_PATTERN = '#\A(?:[A-Za-z0-9./_-]|\{YEAR\}|\{YY\}|\{G\}|\{K\}|\{0+\}|\{N+\}|\{ACAK(?::[1-5])?\})+\z#';

    private const SEQUENCE_TOKEN = '/\{(0+|N+)\}/';

    /**
     * Characters of the random part: uppercase letters and digits without look-alikes (no O, I, L, 0,
     * 1), easy to read aloud and type (D-049).
     */
    public const RANDOM_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    /**
     * Length of {ACAK} without a number; {ACAK:n} sets 1–5.
     */
    public const RANDOM_DEFAULT_LENGTH = 4;

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Next number for a registration of the academic year ($year: academic_years row), the initial
     * wave number and the initial class code.
     *
     * @param array<string, mixed> $year
     *
     * @throws NumberSequenceFull
     */
    public function next(array $year, int $waveNumber, int $classCode): string
    {
        $format = self::currentFormat();
        $max    = self::maxSequence($format);
        $scope  = self::scope((int) $year['id']);
        $table  = $this->db->prefixTable('registration_counters');

        // Nested inside the caller's transaction, only the outermost begin/commit/rollback is real.
        $this->db->transBegin();

        try {
            $row = $this->db->query("SELECT last_number FROM {$table} WHERE scope = ? FOR UPDATE", [$scope])->getRowArray();

            if ($row === null) {
                // Two first registrations at once: INSERT IGNORE lets one win, then both lock the row.
                $this->db->query("INSERT IGNORE INTO {$table} (scope, last_number, updated_at) VALUES (?, 0, ?)", [$scope, date('Y-m-d H:i:s')]);
                $row = $this->db->query("SELECT last_number FROM {$table} WHERE scope = ? FOR UPDATE", [$scope])->getRowArray();
            }

            $sequence = (int) ($row['last_number'] ?? 0);

            // Skip numbers that already exist (e.g. the counter was reset by hand): never reuse one.
            do {
                $sequence++;

                if ($sequence > $max) {
                    throw new NumberSequenceFull($max);
                }

                $number = self::format($format, (string) $year['code'], $sequence, $waveNumber, $classCode);
            } while ($this->exists($number));

            $this->db->query("UPDATE {$table} SET last_number = ?, updated_at = ? WHERE scope = ?", [$sequence, date('Y-m-d H:i:s'), $scope]);
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        $this->db->transCommit();

        return $number;
    }

    /**
     * How much of the sequence of the year is used: numbers issued, the largest possible, the share
     * and whether staff should be warned (90%, D-117).
     *
     * @return array{used: int, max: int, share: float, warning: bool, full: bool}
     */
    public function usage(int $academicYearId): array
    {
        $max  = self::maxSequence(self::currentFormat());
        $row  = $this->db->table('registration_counters')->select('last_number')->where('scope', self::scope($academicYearId))->get()->getRowArray();
        $used = (int) ($row['last_number'] ?? 0);

        return [
            'used'    => $used,
            'max'     => $max,
            'share'   => $max > 0 ? $used / $max : 1.0,
            'warning' => $used >= (int) ceil($max * self::WARNING_SHARE),
            'full'    => $used >= $max,
        ];
    }

    /**
     * The configured format, or the default when the setting is not valid.
     */
    public static function currentFormat(): string
    {
        $format = (string) setting('Pendaftaran.numberFormat');

        return self::isValidFormat($format) ? $format : self::DEFAULT_FORMAT;
    }

    /**
     * Counter scope: "year:<academic_year_id>", or "all" when numbers never restart.
     */
    public static function scope(int $academicYearId): string
    {
        return setting('Pendaftaran.numberScope') === 'never' ? 'all' : 'year:' . $academicYearId;
    }

    /**
     * The largest sequence the format can hold: 999 for {NNN}, 9999 for {0000}.
     */
    public static function maxSequence(string $format): int
    {
        if (preg_match(self::SEQUENCE_TOKEN, $format, $m) !== 1) {
            return 0;
        }

        return (int) str_repeat('9', min(9, strlen($m[1])));
    }

    /**
     * Applies the format: {YEAR} → 2027, {YY} → 27, {G} → wave number, {K} → class code, {NNN} / {000}
     * → zero-padded sequence, {ACAK} / {ACAK:n} → n random characters from RANDOM_ALPHABET (n ≤ 5).
     *
     * @param (callable(int): string)|null $random Generates n random characters (tests pass a fixed one)
     */
    public static function format(string $format, string $academicYear, int $sequence, int $waveNumber = 1, int $classCode = 1, ?callable $random = null): string
    {
        $year = (string) (int) substr($academicYear, 0, 4);
        $random ??= self::random(...);

        return (string) preg_replace_callback(
            '/\{(YEAR|YY|G|K|0+|N+|ACAK(?::([1-5]))?)\}/',
            static fn (array $m): string => match (true) {
                $m[1] === 'YEAR'               => $year,
                $m[1] === 'YY'                 => substr($year, -2),
                $m[1] === 'G'                  => (string) $waveNumber,
                $m[1] === 'K'                  => (string) $classCode,
                str_starts_with($m[1], 'ACAK') => $random(isset($m[2]) && $m[2] !== '' ? (int) $m[2] : self::RANDOM_DEFAULT_LENGTH),
                default                        => str_pad((string) $sequence, strlen($m[1]), '0', STR_PAD_LEFT),
            },
            $format,
        );
    }

    /**
     * $length characters from RANDOM_ALPHABET (cryptographically random).
     */
    public static function random(int $length): string
    {
        $length = max(1, min(5, $length));
        $max    = strlen(self::RANDOM_ALPHABET) - 1;
        $out    = '';

        for ($i = 0; $i < $length; $i++) {
            $out .= self::RANDOM_ALPHABET[random_int(0, $max)];
        }

        return $out;
    }

    /**
     * A format is valid when it uses only allowed characters, has exactly one sequence token (at most
     * 9 digits), at most one random token, at most one {G} and one {K}, and its numbers fit the column
     * (30 characters).
     */
    public static function isValidFormat(string $format): bool
    {
        if (preg_match(self::FORMAT_PATTERN, $format) !== 1 || preg_match_all(self::SEQUENCE_TOKEN, $format) !== 1) {
            return false;
        }

        if (preg_match_all('/\{ACAK(?::[1-5])?\}/', $format) > 1 || substr_count($format, '{G}') > 1 || substr_count($format, '{K}') > 1) {
            return false;
        }

        if (self::maxSequence($format) <= 0 || preg_match('/\{(0|N){10,}\}/', $format) === 1) {
            return false;
        }

        return strlen(self::format($format, '2027/2028', self::maxSequence($format), 9, 9, static fn (int $n): string => str_repeat('X', $n))) <= 30;
    }

    private function exists(string $number): bool
    {
        return $this->db->table('registrations')->where('registration_number', $number)->countAllResults() > 0;
    }
}
