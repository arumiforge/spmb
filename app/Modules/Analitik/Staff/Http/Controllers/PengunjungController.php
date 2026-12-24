<?php

declare(strict_types=1);

namespace App\Modules\Analitik\Staff\Http\Controllers;

use App\Models\User;
use App\Modules\Analitik\Enums\BreakdownDimension;
use App\Modules\Analitik\Staff\Support\VisitorRange;
use App\Modules\Analitik\Staff\Support\VisitorReport;
use App\Modules\Pengaturan\Http\Support\SettingsForm;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pengunjung situs (`/admin/pengunjung`, permission `analitik.view`, D-106, D-265): how many people open the public
 * website per day, which pages they open and where they come from, for a range in the address. Only daily totals
 * exist, no personal data. Holders of `situs.kelola` also get the footer counter switch.
 */
final readonly class PengunjungController
{
    public function __construct(private VisitorReport $report, private SettingsForm $form) {}

    public function __invoke(Request $request): Response
    {
        $range = VisitorRange::fromRequest($request);
        $title = (string) __('AnalitikAdmin.title');
        $days = $this->report->daily($range);
        $visitors = array_sum(array_column($days, 'visitors'));
        $views = array_sum(array_column($days, 'views'));
        $previous = $this->report->previous($range);
        $empty = $views === 0 && $visitors === 0;
        $user = $request->user();

        return Inertia::render('Analitik/Pengunjung', [
            'title' => $title,
            'description' => (string) __('AnalitikAdmin.description'),
            'breadcrumbs' => [['label' => $title]],
            'url' => route('pengunjung', absolute: false),
            'range' => [
                'key' => $range->key,
                'presets' => VisitorRange::PRESETS,
                'from' => $range->from->toDateString(),
                'until' => $range->until->toDateString(),
                'today' => $range->today->toDateString(),
                'days' => $range->days(),
                // What the date form shows: a refused range keeps what the person typed.
                'fields' => [
                    'from' => $this->typed($request, VisitorRange::FROM, $range) ?? $range->from->toDateString(),
                    'until' => $this->typed($request, VisitorRange::UNTIL, $range) ?? $range->until->toDateString(),
                ],
                'error' => $range->error === null ? null : (string) __('AnalitikAdmin.range.errors.'.$range->error),
            ],
            'recorded' => $this->report->hasRecords(),
            'empty' => $empty,
            'today' => $this->report->totals($range->today, $range->today),
            'totals' => ['visitors' => $visitors, 'views' => $views],
            'previous' => $previous,
            'days' => $days,
            'breakdowns' => $empty ? [] : array_map(fn (BreakdownDimension $dimension): array => [
                'key' => $dimension->value,
                'rows' => $this->report->breakdown($dimension, $range),
            ], BreakdownDimension::cases()),
            'settings' => $user instanceof User && $user->can('situs.kelola') ? [
                'fields' => $this->form->fields(PengunjungSettingsController::FIELDS),
                'values' => $this->form->values(PengunjungSettingsController::FIELDS),
                'action' => route('pengunjung.pengaturan', absolute: false),
            ] : null,
        ]);
    }

    private function typed(Request $request, string $name, VisitorRange $range): ?string
    {
        $value = $range->error === null ? null : $request->query($name, '');

        return is_string($value) ? mb_substr($value, 0, 10) : null;
    }
}
