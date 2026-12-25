<?php

declare(strict_types=1);

namespace App\Modules\Tes\Http\Controllers\Nilai;

use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Tes\Models\TestComponent;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Providers\TesServiceProvider;
use App\Modules\Tes\Support\DayLabel;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Persetujuan Nilai" (`/admin/tes/nilai/persetujuan`, permission `nilai.setujui`; D-123, D-155): the sessions of the
 * current year where somebody came or has values, latest first. `?saring=draf` keeps those with drafts waiting.
 */
final readonly class PersetujuanNilaiController
{
    /** Value of `saring` for sessions with drafts waiting. */
    public const string DRAFTS = 'draf';

    public function __construct(private PersetujuanNilaiCounts $counts) {}

    public function __invoke(Request $request): Response
    {
        $yearId = AcademicYear::current()->id ?? 0;
        $counts = $this->counts->ofYear($yearId);
        $drafts = $request->query('saring') === self::DRAFTS;
        $sessions = TestSession::query()->with('room')->where('academic_year_id', $yearId)->whereKey(array_keys($counts))
            ->latest('test_date')->latest('starts_at')->latest('id')->get()
            ->map(static fn (TestSession $session): array => [
                'id' => $session->id,
                'day' => DayLabel::of($session->test_date),
                'time' => $session->starts_at.'–'.$session->ends_at,
                'label' => $session->label ?? '',
                'room' => $session->room->name,
                'counts' => $counts[$session->id],
                'url' => route('tes.nilai.persetujuan.sesi', $session, absolute: false),
            ]);
        $waiting = $sessions->filter(static fn (array $session): bool => $session['counts']['draft'] > 0);
        $title = Copy::get('NilaiPersetujuan.title');

        return Inertia::render('Tes/NilaiPersetujuan', [
            'title' => $title,
            'description' => Copy::get('NilaiPersetujuan.subtitle'),
            'breadcrumbs' => [['label' => Copy::get('NilaiPersetujuan.crumb')], ['label' => $title]],
            'sessions' => ($drafts ? $waiting : $sessions)->values()->all(),
            'filter' => $drafts ? self::DRAFTS : null,
            'totals' => ['all' => $sessions->count(), 'drafts' => $waiting->count()],
            'hasComponents' => TestComponent::query()->where('academic_year_id', $yearId)->where('is_active', true)->exists(),
            'links' => [
                'all' => route('tes.nilai.persetujuan', absolute: false),
                'drafts' => route('tes.nilai.persetujuan', ['saring' => self::DRAFTS], absolute: false),
                'components' => $request->user()?->can(TesServiceProvider::SCORE_COMPONENTS) === true
                    ? route('pengaturan.tes.nilai', absolute: false)
                    : null,
            ],
        ]);
    }
}
