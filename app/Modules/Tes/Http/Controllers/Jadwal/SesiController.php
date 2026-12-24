<?php

declare(strict_types=1);

namespace App\Modules\Tes\Http\Controllers\Jadwal;

use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Pengaturan\Support\SchoolTime;
use App\Modules\Tes\Models\TestRoom;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Sessions\SaveSession;
use App\Modules\Tes\Support\DayLabel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Sesi Tes" (`/admin/tes/sesi`, permission `tes.atur`, D-059, D-061, D-064, D-151): the current academic year's
 * sessions, filtered by date range, room, wave and status, with seats taken against the quota; add or change one
 * session (SaveSession), switch it off or on, and delete one that never had a participant. A session with
 * participants is switched off instead.
 */
final class SesiController extends JadwalController
{
    public const int PER_PAGE = 50;

    public function index(Request $request): Response
    {
        $title = self::line('sessions.title');
        $year = AcademicYear::current();
        $filters = $this->filters($request);
        $sessions = $year instanceof AcademicYear
            ? $this->query($year, $filters)->paginate(self::PER_PAGE)->withQueryString()
            : null;

        return Inertia::render('Tes/Sesi', [
            'title' => $title,
            'description' => self::line('sessions.description'),
            'breadcrumbs' => self::crumbs($title),
            'hasYear' => $year instanceof AcademicYear,
            'filters' => $filters,
            'sessions' => $sessions instanceof LengthAwarePaginator
                ? array_values(array_map($this->row(...), $sessions->items()))
                : [],
            'pagination' => $sessions instanceof LengthAwarePaginator ? [
                'page' => $sessions->currentPage(),
                'lastPage' => $sessions->lastPage(),
                'total' => $sessions->total(),
                'previous' => $sessions->previousPageUrl(),
                'next' => $sessions->nextPageUrl(),
            ] : null,
            'rooms' => TestRoom::query()->ordered()->get()
                ->map(static fn (TestRoom $room): array => [
                    'id' => $room->id,
                    'name' => $room->name,
                    'capacity' => $room->capacity,
                    'isActive' => $room->is_active,
                ])->all(),
            'waves' => $year instanceof AcademicYear
                ? RegistrationWave::query()->where('academic_year_id', $year->id)->ordered()->get()
                    ->map(static fn (RegistrationWave $wave): array => ['id' => $wave->id, 'name' => $wave->name])->all()
                : [],
            'limits' => [
                'quotaMax' => SaveSession::QUOTA_MAX,
                'labelMax' => SaveSession::LABEL_MAX,
                'notesMax' => SaveSession::NOTES_MAX,
            ],
            'urls' => [
                'index' => route('tes.sesi', absolute: false),
                'store' => route('tes.sesi.store', absolute: false),
                'rooms' => route('tes.ruang', absolute: false),
            ],
        ]);
    }

    public function store(Request $request, SaveSession $save): RedirectResponse
    {
        return self::attempt(
            fn (): string => self::line('sessions.added', ['name' => $this->name($save->handle($request->all()))]),
            $this->back(),
        );
    }

    public function update(Request $request, TestSession $testSession, SaveSession $save): RedirectResponse
    {
        return self::attempt(
            fn (): string => self::line('sessions.saved', ['name' => $this->name($save->handle($request->all(), $testSession))]),
            $this->back(),
        );
    }

    public function status(Request $request, TestSession $testSession): RedirectResponse
    {
        $request->validate(['active' => ['required', 'boolean']]);
        $active = $request->boolean('active');

        return self::attempt(function () use ($testSession, $active): string {
            $testSession->update(['is_active' => $active]);

            return self::line($active ? 'sessions.activated' : 'sessions.deactivated', ['name' => $this->name($testSession)]);
        }, $this->back());
    }

    /** Deleted only while it never had a participant (D-061, D-151); otherwise it is switched off. */
    public function destroy(TestSession $testSession): RedirectResponse
    {
        return self::attempt(function () use ($testSession): string {
            $count = $testSession->assignments()->count();

            if ($count > 0) {
                throw ValidationException::withMessages([
                    'row' => self::line('sessions.inUse', ['name' => $this->name($testSession), 'count' => $count]),
                ]);
            }

            $testSession->delete();

            return self::line('sessions.deleted', ['name' => $this->name($testSession)]);
        }, $this->back());
    }

    /**
     * The list filters from the query string. Without `dari` the list starts today (school time zone); an empty
     * `dari` shows every date.
     *
     * @return array{from: string, to: string, room: string, wave: string, status: string}
     */
    private function filters(Request $request): array
    {
        $date = (static fn (mixed $value): string => is_string($value)
            && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $part) === 1
            && checkdate((int) $part[2], (int) $part[3], (int) $part[1]) ? $value : '');
        $from = $request->query->has('dari')
            ? $date($request->query('dari'))
            : now(resolve(SchoolTime::class)->zone())->toDateString();
        $room = $request->query('ruang');
        $wave = $request->query('gelombang');
        $status = $request->query('status');

        return [
            'from' => $from,
            'to' => $date($request->query('sampai')),
            'room' => is_string($room) && ctype_digit($room) ? $room : '',
            'wave' => is_string($wave) && ($wave === 'tanpa' || ctype_digit($wave)) ? $wave : '',
            'status' => in_array($status, ['aktif', 'nonaktif'], true) ? $status : '',
        ];
    }

    /**
     * @param  array{from: string, to: string, room: string, wave: string, status: string}  $filters
     * @return Builder<TestSession>
     */
    private function query(AcademicYear $year, array $filters): Builder
    {
        return TestSession::query()
            ->where('academic_year_id', $year->id)
            ->with(['room', 'wave'])
            ->withCount('assignments')
            ->when($filters['from'] !== '', static fn (Builder $query) => $query->whereDate('test_date', '>=', $filters['from']))
            ->when($filters['to'] !== '', static fn (Builder $query) => $query->whereDate('test_date', '<=', $filters['to']))
            ->when($filters['room'] !== '', static fn (Builder $query) => $query->where('room_id', (int) $filters['room']))
            ->when($filters['wave'] === 'tanpa', static fn (Builder $query) => $query->whereNull('wave_id'))
            ->when(ctype_digit($filters['wave']), static fn (Builder $query) => $query->where('wave_id', (int) $filters['wave']))
            ->when($filters['status'] !== '', static fn (Builder $query) => $query->where('is_active', $filters['status'] === 'aktif'))
            ->ordered();
    }

    /**
     * @return array<string, mixed>
     */
    private function row(TestSession $session): array
    {
        $filled = (int) $session->assignments_count;

        return [
            'id' => $session->id,
            'name' => $this->name($session),
            'date' => $session->test_date->toDateString(),
            'startsAt' => $session->starts_at,
            'endsAt' => $session->ends_at,
            'roomId' => $session->room_id,
            'roomName' => $session->room->name,
            'quota' => $session->quota,
            'filled' => $filled,
            'free' => $session->freeSeats(),
            'waveId' => $session->wave_id,
            'waveName' => $session->wave?->name,
            'label' => $session->label,
            'notes' => $session->notes,
            'isActive' => $session->is_active,
            'isPast' => $session->isPast(),
            'urls' => [
                'update' => route('tes.sesi.update', $session, absolute: false),
                'status' => route('tes.sesi.status', $session, absolute: false),
                'destroy' => route('tes.sesi.destroy', $session, absolute: false),
            ],
        ];
    }

    /** The label, else "room, date time" for messages. */
    private function name(TestSession $session): string
    {
        if ($session->label !== null && $session->label !== '') {
            return $session->label;
        }

        return self::line('sessions.nameFallback', [
            'room' => $session->room->name,
            'date' => DayLabel::of($session->test_date),
            'time' => $session->starts_at.'–'.$session->ends_at,
        ]);
    }

    /** Back to the list with its filters when the request came from it (same host and path), else the plain list. */
    private function back(): string
    {
        $list = route('tes.sesi', absolute: false);
        $previous = parse_url(url()->previous());

        if (! is_array($previous) || ($previous['host'] ?? null) !== request()->getHost() || ($previous['path'] ?? null) !== $list) {
            return $list;
        }

        return isset($previous['query']) ? $list.'?'.$previous['query'] : $list;
    }
}
