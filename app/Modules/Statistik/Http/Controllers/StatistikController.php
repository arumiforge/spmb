<?php

declare(strict_types=1);

namespace App\Modules\Statistik\Http\Controllers;

use App\Models\User;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Statistik\Enums\Breakdown;
use App\Modules\Statistik\Support\SmallCounts;
use App\Modules\Statistik\Support\StatistikReport;
use App\Modules\Statistik\Support\StatistikYear;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Statistik pendaftar (`/admin/statistik`, permission `laporan.view`, D-111, D-152, D-262): counts of one academic
 * year's registrations by wave, class, status, origin school and home region, with summary tiles. Every count of
 * one or two is "< 3" already here (SmallCounts); no names, numbers or interview data are sent. Holders of
 * `laporan.export` get a CSV link per breakdown.
 */
final readonly class StatistikController
{
    public function __construct(private StatistikReport $report) {}

    public function __invoke(Request $request): Response
    {
        $year = StatistikYear::fromRequest($request);
        $user = $request->user();
        $canDownload = $user instanceof User && $user->can('laporan.export');
        $title = (string) __('Statistik.title');
        $tiles = $year instanceof AcademicYear ? $this->report->tiles($year) : null;
        $empty = $tiles === null || $tiles['total'] === 0;

        return Inertia::render('Statistik/Index', [
            'title' => $title,
            'description' => (string) __('Statistik.description'),
            'breadcrumbs' => [['label' => $title]],
            'url' => route('statistik', absolute: false),
            'years' => AcademicYear::query()->ordered()->get()
                ->map(static fn (AcademicYear $choice): array => ['value' => (string) $choice->id, 'label' => $choice->name])
                ->values()->all(),
            'year' => $year instanceof AcademicYear ? ['id' => (string) $year->id, 'name' => $year->name] : null,
            'empty' => $empty,
            'tiles' => array_map(
                static fn (string $key): array => ['key' => $key, 'value' => SmallCounts::value($tiles[$key] ?? 0)],
                ['total', 'active', 'verified', 'cancelled', 'online'],
            ),
            'sections' => $empty || ! $year instanceof AcademicYear ? [] : array_map(fn (Breakdown $breakdown): array => [
                'slug' => $breakdown->value,
                'key' => $breakdown->textKey(),
                'rows' => SmallCounts::rows($this->report->rows($breakdown, $year), $breakdown->sortsByCount()),
                'downloadUrl' => $canDownload
                    ? route('statistik.unduh', ['bagian' => $breakdown->value, StatistikYear::PARAMETER => $year->id], absolute: false)
                    : null,
            ], Breakdown::cases()),
            'canDownload' => $canDownload,
        ]);
    }
}
