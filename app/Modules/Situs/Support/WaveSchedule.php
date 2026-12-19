<?php

declare(strict_types=1);

namespace App\Modules\Situs\Support;

use App\Http\Frontend\Locales;
use App\Http\Frontend\PublicRoute;
use App\Modules\Pengaturan\Enums\WaveStatus;
use App\Modules\Pengaturan\Forms\StandardFlow;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Pengaturan\Support\SchoolTime;
use App\Modules\Situs\Data\BerandaKeyDateData;
use App\Modules\Situs\Data\WaveData;
use App\Modules\Situs\Data\WaveLinksData;
use App\Modules\Situs\Data\WaveMomentData;
use App\Modules\Situs\Data\WaveStageData;
use App\Modules\Situs\Providers\SitusServiceProvider;
use App\Platform\Modules\ModuleManager;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Route;

/**
 * The registration waves of the current academic year as the public sees them, shared by the home page and /jadwal
 * (D-121, D-235): active waves in time order, each with its state, its dated stages and every moment written in the
 * school's time zone (SchoolTime) and the page language. Read only; the waves are kept by Pengaturan (R8).
 */
final readonly class WaveSchedule
{
    /** Short names of the school time zones, the same in every language. */
    public const array ZONE_NAMES = ['Asia/Jakarta' => 'WIB', 'Asia/Makassar' => 'WITA', 'Asia/Jayapura' => 'WIT'];

    /** Most coming dates the home page lists. */
    public const int KEY_DATES = 4;

    /** Route of R11's public form; the register button shows once it exists (D-235). */
    public const string REGISTER_ROUTE = 'pendaftaran.formulir';

    public function __construct(private SchoolTime $time, private ModuleManager $modules) {}

    /** Links in the page language: register when R11's form exists, requirements and schedule while Situs is on. */
    public function links(?string $locale = null): WaveLinksData
    {
        $locale ??= Locales::current();
        $situs = $this->modules->isEnabled(SitusServiceProvider::KEY);

        return new WaveLinksData(
            register: $this->url(self::REGISTER_ROUTE, $locale),
            requirements: $situs ? $this->url('situs.persyaratan', $locale) : null,
            schedule: $situs ? $this->url('situs.jadwal', $locale) : null,
        );
    }

    /** The current academic year, if the school set one. */
    public function year(): ?AcademicYear
    {
        return AcademicYear::current();
    }

    /**
     * Active waves of the year (default: the current one) in time order.
     *
     * @return list<WaveData>
     */
    public function waves(?AcademicYear $year = null, ?CarbonInterface $now = null, ?string $locale = null): array
    {
        $year ??= $this->year();

        if (! $year instanceof AcademicYear) {
            return [];
        }

        $now = CarbonImmutable::instance($now ?? now());
        $locale ??= Locales::current();
        $stages = $this->datedStages();
        $waves = [];

        foreach (RegistrationWave::query()->whereBelongsTo($year)->active()->ordered()->get() as $wave) {
            $waves[] = $this->wave($wave, $now, $locale, $stages);
        }

        return $waves;
    }

    /**
     * The coming dates of the waves (opening, closing, announcement, start of re-registration), soonest first.
     *
     * @param  list<WaveData>  $waves
     * @return list<BerandaKeyDateData>
     */
    public function keyDates(array $waves, ?CarbonInterface $now = null, int $limit = self::KEY_DATES): array
    {
        $now = CarbonImmutable::instance($now ?? now());
        $dates = [];

        foreach ($waves as $wave) {
            $candidates = ['opens' => $wave->opens, 'closes' => $wave->closes];

            foreach ($wave->stages as $stage) {
                if (in_array($stage->key, ['announcement', 'reregistration'], true) && $stage->start instanceof WaveMomentData) {
                    $candidates[$stage->key] = $stage->start;
                }
            }

            foreach ($candidates as $key => $moment) {
                if (CarbonImmutable::parse($moment->iso)->gte($now)) {
                    $dates[] = new BerandaKeyDateData(key: $key, wave: $wave->name, moment: $moment);
                }
            }
        }

        usort($dates, static fn (BerandaKeyDateData $a, BerandaKeyDateData $b): int => CarbonImmutable::parse($a->moment->iso)
            ->getTimestamp() <=> CarbonImmutable::parse($b->moment->iso)->getTimestamp());

        return array_slice($dates, 0, $limit);
    }

    /** WIB, WITA or WIT. */
    public function zoneName(): string
    {
        return self::ZONE_NAMES[$this->time->zone()] ?? $this->time->zone();
    }

    /** An instant in the school's zone and the page language: date with weekday, time with the zone name. */
    public function moment(CarbonInterface $instant, ?string $locale = null): WaveMomentData
    {
        $locale ??= Locales::current();
        $local = CarbonImmutable::instance($instant)->setTimezone($this->time->zone())->settings(['locale' => $locale]);

        return new WaveMomentData(
            iso: $local->toIso8601String(),
            date: $local->translatedFormat($locale === 'ar' ? 'l، j F Y' : 'l, j F Y'),
            time: $local->format($locale === 'id' ? 'H.i' : 'H:i').' '.$this->zoneName(),
        );
    }

    /** The relative URL of a public route in `$locale`, null when the route does not exist. */
    private function url(string $name, string $locale): ?string
    {
        $name = PublicRoute::name($name, $locale);

        return Route::has($name) ? route($name, [], false) : null;
    }

    /**
     * The flow stages that carry a date on the schedule, when they are on in the school's flow (D-228).
     *
     * @return array{test: bool, reregistration: bool}
     */
    private function datedStages(): array
    {
        $enabled = ['test' => false, 'reregistration' => false];

        foreach (StandardFlow::current()['stages'] as $stage) {
            if (array_key_exists($stage['key'], $enabled)) {
                $enabled[$stage['key']] = $stage['enabled'];
            }
        }

        return $enabled;
    }

    /**
     * @param  array{test: bool, reregistration: bool}  $flow
     */
    private function wave(RegistrationWave $wave, CarbonImmutable $now, string $locale, array $flow): WaveData
    {
        $stages = [$this->stage('registration', $wave->opens_at, $wave->closes_at, $now, $locale)];

        if ($flow['test'] && $wave->test_schedule_pending) {
            $stages[] = new WaveStageData(key: 'test', start: null, end: null, state: 'unscheduled', pending: true);
        }

        $stages[] = $this->stage('announcement', $wave->announcement_at, null, $now, $locale);

        if ($flow['reregistration']) {
            $stages[] = $this->stage('reregistration', $wave->reregistration_starts_at, $wave->reregistration_ends_at, $now, $locale);
        }

        $description = $wave->translated('description', $locale);

        return new WaveData(
            id: $wave->id,
            name: (string) $wave->translated('name', $locale),
            description: $description !== null && trim($description) !== '' ? trim($description) : null,
            state: match ($wave->status($now)) {
                WaveStatus::NotOpen => 'upcoming',
                WaveStatus::Open => 'open',
                WaveStatus::Closed => 'closed',
                WaveStatus::Finished => 'finished',
            },
            opens: $this->moment($wave->opens_at, $locale),
            closes: $this->moment($wave->closes_at, $locale),
            quota: $wave->quota !== null && $wave->quota > 0 ? $wave->quota : null,
            stages: $stages,
        );
    }

    /**
     * A stage from its start and optional end: upcoming before the start; current until the end, or for the rest of
     * the start's day (school time) when there is no end; past after that; unscheduled without a start.
     */
    private function stage(string $key, ?CarbonInterface $start, ?CarbonInterface $end, CarbonImmutable $now, string $locale): WaveStageData
    {
        if (! $start instanceof CarbonInterface) {
            return new WaveStageData(key: $key, start: null, end: $end instanceof CarbonInterface ? $this->moment($end, $locale) : null, state: 'unscheduled');
        }

        $state = match (true) {
            $now->lt($start) => 'upcoming',
            $end instanceof CarbonInterface && $now->lte($end) => 'current',
            ! $end instanceof CarbonInterface && $this->time->local($now, 'Y-m-d') === $this->time->local($start, 'Y-m-d') => 'current',
            default => 'past',
        };

        return new WaveStageData(
            key: $key,
            start: $this->moment($start, $locale),
            end: $end instanceof CarbonInterface ? $this->moment($end, $locale) : null,
            state: $state,
        );
    }
}
