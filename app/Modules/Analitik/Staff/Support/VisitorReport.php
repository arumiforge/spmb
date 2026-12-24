<?php

declare(strict_types=1);

namespace App\Modules\Analitik\Staff\Support;

use App\Modules\Analitik\Enums\BreakdownDimension;
use App\Modules\Analitik\Models\AnalyticsBreakdown;
use App\Modules\Analitik\Models\AnalyticsDay;
use App\Modules\Analitik\Support\VisitBuffer;
use Carbon\CarbonImmutable;
use stdClass;

/**
 * Numbers of the Pengunjung page, read only from the daily totals (`analytics_daily`, `analytics_daily_breakdowns`,
 * D-236): nothing about a single visitor exists there. Visitors are unique per day only (the hash salt changes every
 * day), so visitors of a range are the sum of its days; the page says so.
 */
final readonly class VisitorReport
{
    /** Named groups per breakdown; the smaller ones are added up in the last, grey row. */
    public const int TOP = 10;

    /** Whether the school ever had a counted visit. */
    public function hasRecords(): bool
    {
        return AnalyticsDay::query()->where('page_views', '>', 0)->exists();
    }

    /**
     * Every day of the range, oldest first; a day without a row counts as 0.
     *
     * @return list<array{date: string, visitors: int, views: int}>
     */
    public function daily(VisitorRange $range): array
    {
        $rows = [];

        foreach (AnalyticsDay::query()->whereBetween('date', $this->bounds($range->from, $range->until))->get() as $day) {
            $rows[$day->date->toDateString()] = $day;
        }

        $days = [];

        for ($date = $range->from; $date->lessThanOrEqualTo($range->until); $date = $date->addDay()) {
            $key = $date->toDateString();
            $row = $rows[$key] ?? null;
            $days[] = ['date' => $key, 'visitors' => $row->visitors ?? 0, 'views' => $row->page_views ?? 0];
        }

        return $days;
    }

    /**
     * Visitors and opened pages between two dates, both included.
     *
     * @return array{visitors: int, views: int}
     */
    public function totals(CarbonImmutable $from, CarbonImmutable $until): array
    {
        $days = AnalyticsDay::query()->whereBetween('date', $this->bounds($from, $until));

        return ['visitors' => $this->int($days->clone()->sum('visitors')), 'views' => $this->int($days->clone()->sum('page_views'))];
    }

    /**
     * Totals of the equally long period before the range; null when it has no visits, or when counting had not started
     * by its first day (a half-counted period would make every comparison look like growth).
     *
     * @return array{visitors: int, views: int}|null
     */
    public function previous(VisitorRange $range): ?array
    {
        [$from, $until] = $range->previous();

        if (AnalyticsDay::query()->where('date', '<=', $from->toDateString())->doesntExist()) {
            return null;
        }

        $totals = $this->totals($from, $until);

        return $totals['visitors'] + $totals['views'] > 0 ? $totals : null;
    }

    /**
     * Opened pages per group of the range, largest first; the unnamed and smaller groups together last.
     *
     * @return list<array{label: string, value: int, other: bool}>
     */
    public function breakdown(BreakdownDimension $dimension, VisitorRange $range): array
    {
        $rows = AnalyticsBreakdown::query()
            ->toBase()
            ->where('dimension', $dimension->value)
            ->whereBetween('date', $this->bounds($range->from, $range->until))
            ->groupBy('value')
            ->selectRaw('value, SUM(views) AS total')
            ->orderByDesc('total')
            ->orderBy('value')
            ->get();

        $named = [];
        $other = 0;

        /** @var stdClass $row */
        foreach ($rows as $row) {
            $value = is_string($row->value ?? null) ? $row->value : '';
            $total = $this->int($row->total ?? 0);
            $label = $this->label($dimension, $value);

            if ($total <= 0) {
                continue;
            }

            if ($label === null || count($named) >= self::TOP) {
                $other += $total;

                continue;
            }

            $named[] = ['label' => $label, 'value' => $total, 'other' => false];
        }

        if ($other > 0) {
            $line = $dimension === BreakdownDimension::Page ? 'otherPages' : 'other';
            $named[] = ['label' => (string) __('AnalitikAdmin.'.$line), 'value' => $other, 'other' => true];
        }

        return $named;
    }

    /** The group's name for staff; null when it belongs in the last row. */
    private function label(BreakdownDimension $dimension, string $value): ?string
    {
        if ($value === '' || $value === VisitBuffer::OTHER) {
            return null;
        }

        return match ($dimension) {
            BreakdownDimension::Page => PublicPageNames::label($value),
            BreakdownDimension::Referrer => $value === VisitBuffer::DIRECT ? (string) __('AnalitikAdmin.direct') : $value,
            BreakdownDimension::Device => in_array($value, ['mobile', 'tablet', 'desktop'], true)
                ? (string) __('AnalitikAdmin.devices.'.$value)
                : null,
            BreakdownDimension::Language => in_array($value, ['id', 'en', 'ar'], true)
                ? (string) __('AnalitikAdmin.languages.'.$value)
                : null,
        };
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function bounds(CarbonImmutable $from, CarbonImmutable $until): array
    {
        return [$from->toDateString(), $until->toDateString()];
    }

    private function int(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }
}
