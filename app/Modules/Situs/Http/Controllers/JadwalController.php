<?php

declare(strict_types=1);

namespace App\Modules\Situs\Http\Controllers;

use App\Http\Frontend\Locales;
use App\Modules\Situs\Data\JadwalData;
use App\Modules\Situs\Support\Chrome\SettingReader;
use App\Modules\Situs\Support\WaveSchedule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public page "Jadwal" (`situs.jadwal`, D-235): the current academic year and its active waves with their stages and
 * dates in the school's time zone and the page language (WaveSchedule); an empty state when nothing is planned.
 */
final readonly class JadwalController
{
    public function __construct(private WaveSchedule $schedule, private SettingReader $settings) {}

    public function __invoke(): Response
    {
        $locale = Locales::current();
        $year = $this->schedule->year();

        return Inertia::render('Situs/Jadwal', new JadwalData(
            academicYear: $year?->code,
            intro: $this->settings->translated('site.schedule.intro') ?: null,
            waves: $this->schedule->waves($year, locale: $locale),
            zone: $this->schedule->zoneName(),
            links: $this->schedule->links($locale),
        ));
    }
}
