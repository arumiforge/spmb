<?php

declare(strict_types=1);

namespace App\Modules\Riwayat\Support;

use App\Modules\Pengaturan\Support\SchoolTime;
use Carbon\CarbonInterface;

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

    public function moment(CarbonInterface $at): string
    {
        return $at->toImmutable()->setTimezone($this->time->zone())->translatedFormat('j F Y, H.i');
    }

    public function zone(): string
    {
        return $this->time->zone();
    }
}
