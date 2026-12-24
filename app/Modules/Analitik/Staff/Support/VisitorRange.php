<?php

declare(strict_types=1);

namespace App\Modules\Analitik\Staff\Support;

use App\Tenancy\Tasks\SetLocaleAndTimezoneTask;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * The days the Pengunjung page shows, from the address (`?rentang=7|30|90|tahun`, or `?rentang=pilih&dari=…&sampai=…`),
 * as dates in the school's time zone (the days CountVisit writes). "tahun" is the calendar year so far: the current
 * academic year often starts months after its registration opens, so it would show nothing. A wrong custom range
 * shows the default range with a message instead of redirecting, so an old or mistyped link always opens.
 */
final readonly class VisitorRange
{
    public const string PARAMETER = 'rentang';

    public const string FROM = 'dari';

    public const string UNTIL = 'sampai';

    public const string YEAR = 'tahun';

    public const string CUSTOM = 'pilih';

    public const string DEFAULT = '30';

    /** Ranges with a link on the page, in order. */
    public const array PRESETS = ['7', '30', '90', self::YEAR];

    /** Longest custom range: one (leap) year. */
    public const int MAX_DAYS = 366;

    /**
     * @param  string  $key  one of PRESETS or CUSTOM
     * @param  string|null  $error  line of lang AnalitikAdmin.range.errors when the custom range was refused
     */
    private function __construct(
        public string $key,
        public CarbonImmutable $from,
        public CarbonImmutable $until,
        public CarbonImmutable $today,
        public ?string $error = null,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $today = self::today();
        $key = $request->query(self::PARAMETER);

        if ($key === self::CUSTOM) {
            return self::custom($request->query(self::FROM), $request->query(self::UNTIL), $today);
        }

        return self::preset(is_string($key) && in_array($key, self::PRESETS, true) ? $key : self::DEFAULT, $today);
    }

    /** Midnight UTC of today's date in the school's time zone: ranges count dates, not moments. */
    public static function today(): CarbonImmutable
    {
        $zone = config(SetLocaleAndTimezoneTask::DISPLAY_TIMEZONE_KEY);
        $zone = is_string($zone) && $zone !== '' ? $zone : SetLocaleAndTimezoneTask::DEFAULT_DISPLAY_TIMEZONE;

        return CarbonImmutable::parse(CarbonImmutable::now($zone)->toDateString(), 'UTC');
    }

    /** Number of days, first and last included. */
    public function days(): int
    {
        return (int) $this->from->diffInDays($this->until) + 1;
    }

    /**
     * First and last day of the equally long period right before this one.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function previous(): array
    {
        return [$this->from->subDays($this->days()), $this->from->subDay()];
    }

    private static function preset(string $key, CarbonImmutable $today, ?string $error = null): self
    {
        $from = $key === self::YEAR ? $today->startOfYear() : $today->subDays((int) $key - 1);

        return new self($key, $from, $today, $today, $error);
    }

    private static function custom(mixed $from, mixed $until, CarbonImmutable $today): self
    {
        $first = self::date($from);
        $last = self::date($until);

        $error = match (true) {
            ! $first instanceof CarbonImmutable || ! $last instanceof CarbonImmutable => 'dates',
            $last->greaterThan($today) => 'future',
            $first->greaterThan($last) => 'order',
            $first->diffInDays($last) >= self::MAX_DAYS => 'long',
            default => null,
        };

        return $error === null && $first instanceof CarbonImmutable && $last instanceof CarbonImmutable
            ? new self(self::CUSTOM, $first, $last, $today)
            : self::preset(self::DEFAULT, $today, $error);
    }

    private static function date(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || preg_match('/\A20\d{2}-(\d{2})-(\d{2})\z/', $value, $match) !== 1) {
            return null;
        }

        return checkdate((int) $match[1], (int) $match[2], (int) substr($value, 0, 4)) ? CarbonImmutable::parse($value, 'UTC') : null;
    }
}
