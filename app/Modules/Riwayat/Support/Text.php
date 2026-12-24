<?php

declare(strict_types=1);

namespace App\Modules\Riwayat\Support;

use App\Modules\Pengaturan\Support\SchoolTime;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Throwable;

/**
 * Lines of lang/id/Riwayat.php and dates in the school's time zone.
 */
final readonly class Text
{
    public function __construct(private SchoolTime $time) {}

    /**
     * @param  array<string, string|int>  $replace
     */
    public static function line(string $key, array $replace = []): string
    {
        return self::find($key, $replace) ?? '';
    }

    /**
     * @param  array<string, string|int>  $replace
     */
    public static function find(string $key, array $replace = []): ?string
    {
        $line = __('Riwayat.'.$key, $replace);

        return is_string($line) && $line !== 'Riwayat.'.$key ? $line : null;
    }

    /** A stored day as "15 Februari 2027"; null when the text is no date. */
    public static function date(string $text): ?string
    {
        try {
            return CarbonImmutable::parse($text)->translatedFormat('j F Y');
        } catch (Throwable) {
            return null;
        }
    }

    /** A clock time or range of the school ("08:00", "08:00–09:30") written like the other times: "08.00". */
    public static function clock(string $text): string
    {
        return str_replace(':', '.', preg_replace('/(\d{2}:\d{2}):\d{2}/', '$1', $text) ?? $text);
    }

    public function moment(CarbonInterface $at): string
    {
        return $at->toImmutable()->setTimezone($this->time->zone())->translatedFormat('j F Y, H.i');
    }

    public function zone(): string
    {
        return $this->time->zone();
    }
}
