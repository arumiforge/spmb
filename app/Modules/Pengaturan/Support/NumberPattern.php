<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Support;

use InvalidArgumentException;

/**
 * The registration number pattern (D-226, setting `registration.number.format`). Tokens: `{YEAR}` (start year of the
 * academic year, four digits), `{YY}` (its last two digits), `{G}` (wave number 1–9), `{K}` (class code 0–9) and
 * exactly one counter, a run of 2–6 `0` or `N` in braces (`{0000}`, `{NNN}`), printed zero-padded to that width.
 * Other text is copied as it is; braces only appear around tokens. A formatted number is at most 60 characters.
 */
final class NumberPattern
{
    public const int MAX_LENGTH = 60;

    public const int MIN_COUNTER = 2;

    public const int MAX_COUNTER = 6;

    /** Example values of preview(). */
    public const int EXAMPLE_WAVE = 1;

    public const int EXAMPLE_CLASS = 1;

    public const int EXAMPLE_COUNTER = 1;

    private const array FIXED_TOKENS = ['YEAR', 'YY', 'G', 'K'];

    /**
     * Friendly problems of a pattern (Indonesian, `PengaturanData.pattern.*`); empty when it can be used.
     *
     * @return list<string>
     */
    public static function validate(string $format): array
    {
        $errors = [];
        $counters = 0;
        $badLength = false;

        foreach (self::parts($format) as $part) {
            if ($part['type'] === 'stray') {
                $errors[] = self::text('braces');
            } elseif ($part['type'] === 'unknown') {
                $errors[] = self::text('unknownToken', ['token' => '{'.$part['value'].'}']);
            } elseif ($part['type'] === 'counter') {
                $counters++;
                $width = strlen($part['value']);
                $badLength = $badLength || $width < self::MIN_COUNTER || $width > self::MAX_COUNTER;
            }
        }

        if ($badLength) {
            $errors[] = self::text('counterLength', ['min' => self::MIN_COUNTER, 'max' => self::MAX_COUNTER]);
        }

        if ($counters === 0) {
            $errors[] = self::text('noCounter');
        } elseif ($counters > 1) {
            $errors[] = self::text('twoCounters');
        }

        if ($errors === [] && mb_strlen(self::preview($format)) > self::MAX_LENGTH) {
            $errors[] = self::text('tooLong', ['max' => self::MAX_LENGTH]);
        }

        return array_values(array_unique($errors));
    }

    /** True when validate() finds no problem. */
    public static function isValid(string $format): bool
    {
        return self::validate($format) === [];
    }

    /**
     * The number for these values. The counter is zero-padded to its width (a larger counter keeps all its digits).
     *
     * @throws InvalidArgumentException when the pattern is not valid
     */
    public static function format(string $format, int $startYear, int $wave, int $class, int $counter): string
    {
        $errors = self::validate($format);

        if ($errors !== []) {
            throw new InvalidArgumentException('Invalid number pattern: '.implode(' ', $errors));
        }

        $result = '';

        foreach (self::parts($format) as $part) {
            $result .= match ($part['type']) {
                'counter' => str_pad((string) $counter, strlen($part['value']), '0', STR_PAD_LEFT),
                'token' => match ($part['value']) {
                    'YEAR' => sprintf('%04d', $startYear),
                    'YY' => sprintf('%02d', $startYear % 100),
                    'G' => (string) $wave,
                    default => (string) $class,
                },
                default => $part['value'],
            };
        }

        return $result;
    }

    /** The pattern filled with example values (this year, wave 1, class 1, counter 1), without validating it. */
    public static function preview(string $format, ?int $startYear = null): string
    {
        $startYear ??= (int) date('Y');
        $result = '';

        foreach (self::parts($format) as $part) {
            $result .= match ($part['type']) {
                'counter' => str_pad((string) self::EXAMPLE_COUNTER, strlen($part['value']), '0', STR_PAD_LEFT),
                'token' => match ($part['value']) {
                    'YEAR' => sprintf('%04d', $startYear),
                    'YY' => sprintf('%02d', $startYear % 100),
                    'G' => (string) self::EXAMPLE_WAVE,
                    default => (string) self::EXAMPLE_CLASS,
                },
                'unknown' => '{'.$part['value'].'}',
                default => $part['value'],
            };
        }

        return $result;
    }

    /**
     * The tokens for the settings page, with a plain Indonesian explanation each.
     *
     * @return list<array{token: string, label: string}>
     */
    public static function tokens(): array
    {
        return [
            ['token' => '{YEAR}', 'label' => self::text('token.year')],
            ['token' => '{YY}', 'label' => self::text('token.yy')],
            ['token' => '{G}', 'label' => self::text('token.wave')],
            ['token' => '{K}', 'label' => self::text('token.class')],
            ['token' => '{0000}', 'label' => self::text('token.counter')],
            ['token' => '{NNN}', 'label' => self::text('token.counterN')],
        ];
    }

    /**
     * The pattern split into plain text, known tokens, counters, unknown tokens and stray braces.
     *
     * @return list<array{type: 'text'|'token'|'counter'|'unknown'|'stray', value: string}>
     */
    private static function parts(string $format): array
    {
        $parts = [];
        preg_match_all('/\{([^{}]*)\}|[{}]|[^{}]+/u', $format, $matches, PREG_SET_ORDER);

        foreach ($matches as $match) {
            $whole = $match[0];

            if ($whole === '{' || $whole === '}') {
                $parts[] = ['type' => 'stray', 'value' => $whole];
            } elseif (! str_starts_with($whole, '{')) {
                $parts[] = ['type' => 'text', 'value' => $whole];
            } else {
                $inner = substr($whole, 1, -1);

                if (in_array($inner, self::FIXED_TOKENS, true)) {
                    $parts[] = ['type' => 'token', 'value' => $inner];
                } elseif (preg_match('/\A(0+|N+)\z/', $inner) === 1) {
                    $parts[] = ['type' => 'counter', 'value' => $inner];
                } else {
                    $parts[] = ['type' => 'unknown', 'value' => $inner];
                }
            }
        }

        return $parts;
    }

    /**
     * @param  array<string, int|string>  $replace
     */
    private static function text(string $key, array $replace = []): string
    {
        return (string) __('PengaturanData.pattern.'.$key, $replace);
    }
}
