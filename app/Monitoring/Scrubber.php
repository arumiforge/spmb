<?php

declare(strict_types=1);

namespace App\Monitoring;

/**
 * Removes personal data from error reports before they leave the server (D-198, D-222): names (by field name, they
 * have no pattern), NIK/NISN/KK and other long numbers, email addresses, phone numbers, IP addresses, tokens,
 * cookies, credentials, query strings, SQL with its values and form contents. Used for server errors (SentryScrubber)
 * and for browser reports (`POST /errors`).
 *
 * It removes too much rather than too little: a report only needs the kind of error and where it happened.
 */
final class Scrubber
{
    public const string REDACTED = '[redacted]';

    /** Field names whose value is always removed (lower case, `-` read as `_`). */
    private const array SENSITIVE_KEYS = [
        'name', 'nama', 'username', 'first_name', 'last_name', 'full_name', 'nama_lengkap', 'nama_panggilan',
        'ayah', 'ibu', 'wali', 'alamat', 'address', 'ip', 'ip_address', 'kk', 'no_kk', 'nomor_kk', 'hp', 'no_hp',
        'wa', 'whatsapp', 'telp', 'tempat_lahir', 'tanggal_lahir', 'birth_date', 'body', 'data', 'form',
        'query_string', 'cookies', 'headers', 'bindings', 'input', 'old', 'answers', 'jawaban', 'user', 'email',
    ];

    /** Parts of a field name whose value is always removed. */
    private const array SENSITIVE_PARTS = [
        'password', 'sandi', 'secret', 'token', 'cookie', 'csrf', 'xsrf', 'authorization', 'api_key', 'apikey',
        'session', 'nik', 'nisn', 'email', 'phone', 'telepon', 'alamat', 'penghasilan', 'income', 'nama', '_name',
        'signature', 'otp', 'passkey', 'credential',
    ];

    /**
     * Free text (an exception message, a log line, a stack trace from the browser).
     */
    public static function text(string $text): string
    {
        $patterns = [
            // Laravel's QueryException puts the SQL with its values at the end of the message.
            '/\bSQL: .*/s' => 'SQL: '.self::REDACTED,
            // PostgreSQL repeats a conflicting value in DETAIL (`Key (nik_hash)=(…) already exists.`).
            '/\bDETAIL:[^\n]*/' => 'DETAIL: '.self::REDACTED,
            '/(invalid input (?:syntax|value) for [^:\n]*: )"[^"\n]*"/i' => '$1"'.self::REDACTED.'"',
            // Credentials and URLs with their query strings.
            '/\b(Bearer|Basic|Token)\s+[A-Za-z0-9\-._~+\/]+=*/i' => '$1 '.self::REDACTED,
            '#\b((?:https?|wss?)://[^\s?\#"\'<>]*)[?\#][^\s"\'<>]*#i' => '$1?'.self::REDACTED,
            '/(?<![\w\/])((?:token|signature|code|key|nik|nisn|email|password)=)[^\s&"\']+/i' => '$1'.self::REDACTED,
            '/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i' => '[email]',
            // Addresses: IPv4, then IPv6 (three colons or more, so times such as 10:11:12 stay).
            '/(?<![\d.])(?:\d{1,3}\.){3}\d{1,3}(?![\d.])/' => '[ip]',
            '/(?<![0-9a-f:])(?:[0-9a-f]{0,4}:){3,7}[0-9a-f]{0,4}(?![0-9a-f:])/i' => '[ip]',
            // Indonesian phone numbers: 08…, 628…, +62 8…, with or without separators.
            '/(?<![\d+])(?:\+?62|0)[\s\-.]?8\d{1,3}(?:[\s\-.]?\d{2,4}){2,4}(?!\d)/' => '[phone]',
            '/\(0\d{2,3}\)\s?\d{3,4}[\s\-.]?\d{3,4}/' => '[phone]',
            // NIK and KK (16 digits), NISN (10) and every other run of 8 digits or more, also in groups of four.
            '/(?<!\d)\d{4}[ .\-]\d{4}[ .\-]\d{4}[ .\-]\d{4}(?!\d)/' => '[number]',
            '/(?<!\d)\d{8,}(?!\d)/' => '[number]',
        ];

        $text = (string) preg_replace(array_keys($patterns), array_values($patterns), $text);

        // Random tokens: 24 characters or more of letters and digits (both), such as a support or QR token.
        return (string) preg_replace_callback(
            '/(?<![A-Za-z0-9_\-])[A-Za-z0-9_\-]{24,}(?![A-Za-z0-9_\-])/',
            static fn (array $match): string => preg_match('/\d/', $match[0]) === 1 && preg_match('/[A-Za-z]/', $match[0]) === 1
                ? '[token]'
                : $match[0],
            $text,
        );
    }

    /**
     * Keys and values of structured data (tags, extra, contexts, breadcrumb data). A sensitive key loses its value;
     * other strings go through text(). Nested at most five levels; deeper values are removed.
     *
     * @template TKey of array-key
     *
     * @param  array<TKey, mixed>  $data
     * @return array<TKey, mixed>
     */
    public static function data(array $data, int $depth = 0): array
    {
        $clean = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && self::sensitiveKey($key)) {
                $clean[$key] = self::REDACTED;

                continue;
            }

            $clean[$key] = match (true) {
                is_string($value) => self::text($value),
                is_array($value) => $depth >= 5 ? self::REDACTED : self::data($value, $depth + 1),
                is_int($value) => abs($value) >= 10_000_000 ? self::REDACTED : $value,
                is_float($value), is_bool($value), $value === null => $value,
                default => self::REDACTED,
            };
        }

        return $clean;
    }

    /**
     * A URL or path reduced to its path: no query string or fragment, and a segment that looks like a token, a
     * long number or an email address replaced. The host is kept when the URL has one.
     */
    public static function path(string $url): string
    {
        $parts = parse_url(trim($url));

        if ($parts === false) {
            return '/';
        }

        $segments = array_map(static function (string $segment): string {
            $segment = rawurldecode($segment);

            return match (true) {
                $segment === '' => '',
                preg_match('/^\d{6,}$/', $segment) === 1 => '{number}',
                preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $segment) === 1 => '{id}',
                strlen($segment) >= 16 && preg_match('/\d/', $segment) === 1 && preg_match('/[A-Za-z]/', $segment) === 1 => '{token}',
                str_contains($segment, '@') => '{email}',
                default => self::text($segment),
            };
        }, explode('/', $parts['path'] ?? '/'));

        $path = '/'.ltrim(implode('/', $segments), '/');
        $host = isset($parts['host']) ? ($parts['scheme'] ?? 'https').'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '') : '';

        return $host.$path;
    }

    public static function sensitiveKey(string $key): bool
    {
        $key = strtolower(str_replace('-', '_', trim($key)));

        if (in_array($key, self::SENSITIVE_KEYS, true)) {
            return true;
        }

        return array_any(self::SENSITIVE_PARTS, fn (string $part): bool => str_contains($key, $part));
    }
}
