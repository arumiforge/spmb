<?php

declare(strict_types=1);

namespace Modules\Situs\Services;

use CodeIgniter\I18n\Time;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Pendaftaran\Models\RegistrationWaveModel;

/**
 * Waves of the current academic year as the public sees them: open, upcoming or closed at a moment
 * (waves open and close at a time, D-121), and whether the online form is open. Each wave row also
 * carries starts_on / ends_on (the dates of opens_at / closes_at) for the pages.
 */
class WaveSchedule
{
    public const OPEN     = 'open';
    public const UPCOMING = 'upcoming';
    public const CLOSED   = 'closed';

    /**
     * Active waves of the year (code; default the current year) in time order, each with a 'state'.
     * $today is a moment ("Y-m-d H:i:s") or a day ("Y-m-d", read as midday); default now.
     *
     * @return list<array<string, mixed>>
     */
    public static function forYear(?string $academicYear = null, ?string $today = null): array
    {
        $year = $academicYear === null
            ? model(AcademicYearModel::class, false)->current()
            : model(AcademicYearModel::class, false)->byCode($academicYear);

        if ($year === null) {
            return [];
        }

        $now   = self::moment($today);
        $waves = model(RegistrationWaveModel::class, false)
            ->where('academic_year_id', (int) $year['id'])
            ->where('is_active', 1)
            ->orderBy('opens_at', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();

        foreach ($waves as &$wave) {
            $wave['starts_on'] = substr((string) $wave['opens_at'], 0, 10);
            $wave['ends_on']   = substr((string) $wave['closes_at'], 0, 10);
            $wave['state']     = self::state($wave, $now);
        }

        return $waves;
    }

    /**
     * @param array<string, mixed> $wave registration_waves row
     */
    public static function state(array $wave, string $now): string
    {
        $now = self::moment($now);

        if ($now < (string) $wave['opens_at']) {
            return self::UPCOMING;
        }

        return $now > (string) $wave['closes_at'] ? self::CLOSED : self::OPEN;
    }

    private static function moment(?string $value): string
    {
        if ($value === null) {
            return Time::now()->toDateTimeString();
        }

        return strlen($value) === 10 ? $value . ' 12:00:00' : $value;
    }

    /**
     * The wave open today, or null.
     *
     * @return array<string, mixed>|null
     */
    public static function current(?string $today = null): ?array
    {
        foreach (self::forYear(null, $today) as $wave) {
            if ($wave['state'] === self::OPEN) {
                return $wave;
            }
        }

        return null;
    }

    /**
     * The next wave that has not started yet, or null.
     *
     * @return array<string, mixed>|null
     */
    public static function next(?string $today = null): ?array
    {
        foreach (self::forYear(null, $today) as $wave) {
            if ($wave['state'] === self::UPCOMING) {
                return $wave;
            }
        }

        return null;
    }

    /**
     * Online registration is open: the master switch is on and a wave covers today.
     */
    public static function onlineOpen(?string $today = null): bool
    {
        return (bool) setting('Pendaftaran.onlineOpen') && self::current($today) !== null;
    }

    /**
     * Registration state for banners on the home and schedule pages.
     *
     * @return array{state: string, text: string, wave: array<string, mixed>|null}
     *                                                                             state: open (online form open) | offline (wave running, online form off) | upcoming | closed
     */
    public static function banner(?string $today = null): array
    {
        $current = self::current($today);

        if ($current !== null) {
            $online = (bool) setting('Pendaftaran.onlineOpen');

            return [
                'state' => $online ? 'open' : 'offline',
                'text'  => $online
                    ? lang('Situs.openBanner', [localized($current, 'name'), tanggal_indo($current['ends_on'])])
                    : lang('Situs.offlineOnly', [localized($current, 'name')]),
                'wave' => $current,
            ];
        }

        $next = self::next($today);

        if ($next !== null) {
            return ['state' => 'upcoming', 'text' => lang('Situs.nextBanner', [localized($next, 'name'), tanggal_indo($next['starts_on'])]), 'wave' => $next];
        }

        return ['state' => 'closed', 'text' => lang('Situs.closedBanner'), 'wave' => null];
    }
}
