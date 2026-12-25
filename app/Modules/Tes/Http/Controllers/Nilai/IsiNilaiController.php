<?php

declare(strict_types=1);

namespace App\Modules\Tes\Http\Controllers\Nilai;

use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Support\SchoolTime;
use App\Modules\Tes\Attendance\SessionCards;
use App\Modules\Tes\Enums\AssignmentStatus;
use App\Modules\Tes\Models\TestComponent;
use App\Modules\Tes\Models\TestResult;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Participants\ParticipantFilters;
use App\Modules\Tes\Participants\ParticipantQuery;
use App\Modules\Tes\Providers\TesServiceProvider;
use App\Modules\Tes\Support\DayLabel;
use App\Modules\Tes\Support\Input;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Isi Nilai" (`/admin/tes/nilai`, permission `nilai.input`; D-123): the sessions of the current year with how many
 * applicants came and how many of them have every active component filled in. Today first, then the past ones.
 */
final readonly class IsiNilaiController
{
    /** Past sessions shown at first, and added by each "Tampilkan lebih banyak". */
    public const int PAST_STEP = 24;

    private const int PAST_MAX = 480;

    public function __construct(private SessionCards $cards, private SchoolTime $time) {}

    public function __invoke(Request $request): Response
    {
        $yearId = AcademicYear::current()->id ?? 0;
        $today = now($this->time->zone())->toDateString();
        $limit = clamp(Input::int($request->query('lewat'), self::PAST_STEP), self::PAST_STEP, self::PAST_MAX);
        $base = static fn () => TestSession::query()->where('academic_year_id', $yearId)->with(['room', 'wave']);

        $upcoming = $base()->whereDate('test_date', '>=', $today)->ordered()->get();
        $past = $base()->whereDate('test_date', '<', $today)
            ->latest('test_date')->latest('starts_at')->latest('id')->limit($limit + 1)->get();
        $shownPast = $past->take($limit);
        $components = array_values(TestComponent::query()->ofYear($yearId)->where('is_active', true)->get()
            ->map(static fn (TestComponent $component): int => $component->id)->all());
        $cards = $this->cards($upcoming->concat($shownPast), $yearId, $components);
        [$now, $later] = $upcoming->partition(static fn (TestSession $session): bool => $session->test_date->toDateString() === $today);
        $pick = static fn (Collection $sessions): array => array_values(array_intersect_key($cards, $sessions->keyBy('id')->all()));
        $title = Copy::get('NilaiIsi.title');
        $manage = $request->user()?->can(TesServiceProvider::SCORE_COMPONENTS) ?? false;

        return Inertia::render('Tes/Nilai', [
            'title' => $title,
            'description' => Copy::get('NilaiIsi.description'),
            'breadcrumbs' => [['label' => Copy::get('NilaiIsi.crumb')], ['label' => $title]],
            'today' => DayLabel::of($today),
            'sessions' => ['today' => $pick($now), 'past' => $pick($shownPast), 'upcoming' => $pick($later)],
            'hasComponents' => $components !== [],
            'abilities' => ['components' => $manage],
            'links' => [
                'components' => $manage ? route('pengaturan.tes.nilai', absolute: false) : null,
                'morePast' => $past->count() > $limit && $limit < self::PAST_MAX
                    ? route('tes.nilai', ['lewat' => $limit + self::PAST_STEP], absolute: false)
                    : null,
            ],
        ]);
    }

    /**
     * @param  Collection<int, TestSession>  $sessions
     * @param  list<int>  $components  the active ones
     * @return array<int, array<string, mixed>> by session id, in the order given
     */
    private function cards(Collection $sessions, int $yearId, array $components): array
    {
        $complete = $this->complete($yearId, $components);

        return array_map(static fn (array $card): array => [
            ...$card,
            'complete' => $complete[Input::int($card['id'])] ?? 0,
            'url' => route('tes.nilai.sesi', ['testSession' => $card['id']], absolute: false),
        ], $this->cards->for($sessions));
    }

    /**
     * Applicants who came and have a value for every active component, per session.
     *
     * @param  list<int>  $components
     * @return array<int, int> by session id
     */
    private function complete(int $yearId, array $components): array
    {
        if ($components === []) {
            return [];
        }

        $filled = TestResult::query()->withValue()->select('registration_id')
            ->whereIn('component_id', $components)
            ->groupBy('registration_id')
            ->havingRaw('count(*) = ?', [count($components)]);

        $complete = [];
        foreach (ParticipantQuery::seated($yearId, new ParticipantFilters)
            ->whereIn('test_assignments.status', [AssignmentStatus::Present, AssignmentStatus::Finished])
            ->whereIn('test_assignments.registration_id', $filled)
            ->get() as $seat) {
            $complete[$seat->session_id] = ($complete[$seat->session_id] ?? 0) + 1;
        }

        return $complete;
    }
}
