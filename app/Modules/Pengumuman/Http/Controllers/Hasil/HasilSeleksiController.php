<?php

declare(strict_types=1);

namespace App\Modules\Pengumuman\Http\Controllers\Hasil;

use App\Models\User;
use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengumuman\Providers\PengumumanServiceProvider;
use App\Modules\Pengumuman\Refusal;
use App\Modules\Pengumuman\Results\Decision;
use App\Modules\Pengumuman\Results\ResultDecisions;
use App\Modules\Pengumuman\Results\ResultFilters;
use App\Modules\Pengumuman\Results\ResultQuery;
use App\Modules\Pengumuman\Results\ResultTable;
use App\Modules\Tes\Support\Input;
use App\Platform\Modules\ModuleManager;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Hasil Seleksi" (`/admin/hasil-seleksi`; D-156): the applicants of the current year with their result, and deciding,
 * approving, opening again and attaching results. Reading needs `pengumuman.kelola`, every change `pengumuman.setujui`.
 * The rules are in ResultDecisions. An action names its applicants in `ids`, or sends `all` and carries the query
 * string of the list; both return to the list as it was.
 */
final readonly class HasilSeleksiController
{
    private const string ROUTE = 'hasil-seleksi';

    /** Refusals that belong to a field of the open dialog; every other one is a toast. */
    private const array FIELDS = ['outcome_id', 'class_type_id', 'note', 'reason', 'announcement_id'];

    public function __construct(private ResultDecisions $decisions, private ModuleManager $modules) {}

    public function index(Request $request, ResultTable $table): Response
    {
        $year = AcademicYear::current();
        $scores = $this->modules->isEnabled('tes');
        $filters = ResultFilters::from($request, $scores);
        $user = $this->staff($request);
        $title = Copy::get('HasilSeleksi.title');
        $approve = $user->can(PengumumanServiceProvider::APPROVE);

        return Inertia::render('Pengumuman/HasilSeleksi/Index', [
            'title' => $title,
            'description' => $year instanceof AcademicYear ? Copy::get('HasilSeleksi.subtitle', ['year' => $year->name]) : Copy::get('HasilSeleksi.noYear'),
            'breadcrumbs' => [['label' => Copy::get('HasilSeleksi.crumb')], ['label' => $title]],
            'results' => $year instanceof AcademicYear ? static fn (): array => $table->page($request, $year, $filters, $scores) : null,
            'options' => $year instanceof AcademicYear ? $table->options($year, $scores) : null,
            'scores' => $scores,
            'limits' => ['note' => ResultDecisions::NOTE_MAX, 'reasonMin' => Refusal::REASON_MIN, 'reasonMax' => Refusal::REASON_MAX, 'bulk' => ResultQuery::BULK_MAX],
            'abilities' => ['approve' => $approve],
            // The page adds the query string of the list itself (it changes while this prop stays).
            'actions' => $approve ? [
                'decide' => route(self::ROUTE.'.tetapkan', absolute: false),
                'approve' => route(self::ROUTE.'.setujui', absolute: false),
                'reopen' => route(self::ROUTE.'.buka', absolute: false),
                'attach' => route(self::ROUTE.'.lampirkan', absolute: false),
                'settings' => route('pengaturan.hasil-seleksi', absolute: false),
            ] : null,
        ]);
    }

    public function decide(Request $request): RedirectResponse
    {
        return $this->attempt($request, function (AcademicYear $year, int $by) use ($request): array {
            $count = $this->decisions->decide($year, $this->targets($request, $year), new Decision(
                Input::int($request->input('outcome_id')),
                Input::intOrNull($request->input('class_type_id')),
                Input::string($request->input('note')),
            ), $by);

            if ($count['saved'] === 0) {
                return ['warning', Copy::get($count['locked'] > 0 ? 'HasilSeleksi.decideAllLocked' : 'HasilSeleksi.decideUnchanged')];
            }

            return ['success', self::sentences([
                'decideDone' => $count['saved'], 'decideSame' => $count['unchanged'], 'decideLocked' => $count['locked'],
            ])];
        });
    }

    public function approve(Request $request): RedirectResponse
    {
        return $this->attempt($request, function (AcademicYear $year, int $by) use ($request): array {
            $count = $this->decisions->approve($year, $this->targets($request, $year), $by);

            return $count['approved'] === 0
                ? ['warning', Copy::get('HasilSeleksi.approveNone')]
                : ['success', self::sentences([
                    'approveDone' => $count['approved'], 'approveShown' => $count['published'], 'approveSkipped' => $count['skipped'],
                ])];
        });
    }

    public function attach(Request $request): RedirectResponse
    {
        return $this->attempt($request, function (AcademicYear $year) use ($request): array {
            $count = $this->decisions->attach($year, Input::int($request->input('announcement_id')), $this->targets($request, $year));

            return $count['attached'] === 0
                ? ['warning', self::sentences(['attachNone' => 1, 'attachDraft' => $count['draft'], 'attachEmpty' => $count['none'], 'attachShown' => $count['shown']])]
                : ['success', self::sentences([
                    ($count['published'] > 0 ? 'attachDoneVisible' : 'attachDone') => $count['attached'],
                    'attachDraft' => $count['draft'], 'attachEmpty' => $count['none'], 'attachShown' => $count['shown'],
                ])];
        });
    }

    public function reopen(Request $request): RedirectResponse
    {
        return $this->attempt($request, function (AcademicYear $year) use ($request): array {
            $stays = $this->decisions->reopen($year, Input::int($request->input('id')), Input::string($request->input('reason')));

            return ['success', Copy::get($stays ? 'HasilSeleksi.reopenHidden' : 'HasilSeleksi.reopenDone')];
        });
    }

    /**
     * @param  Closure(AcademicYear, int): array{string, string}  $change  returns the toast: its kind and text
     *
     * @throws ValidationException
     */
    private function attempt(Request $request, Closure $change): RedirectResponse
    {
        $year = AcademicYear::current();
        abort_unless($year instanceof AcademicYear, 404);
        $back = redirect(route(self::ROUTE, $this->listQuery($request), absolute: false));

        try {
            [$kind, $text] = $change($year, $this->staff($request)->id);
            Inertia::flash($kind, $text);
        } catch (ValidationException $exception) {
            $fields = Arr::only($exception->errors(), self::FIELDS);

            if ($fields !== []) {
                return $back->withErrors($fields);
            }

            Inertia::flash('error', Input::string(Arr::first(Arr::flatten($exception->errors()))));
        }

        return $back;
    }

    /**
     * The chosen applicants, or everyone in the filter of the list. The service checks each of them again.
     *
     * @return list<int>
     *
     * @throws ValidationException
     */
    private function targets(Request $request, AcademicYear $year): array
    {
        if ($request->boolean('all')) {
            $scores = $this->modules->isEnabled('tes');
            $ids = ResultQuery::ids($year, ResultFilters::from($request, $scores), $scores);
        } else {
            $chosen = $request->input('ids');
            $ids = array_values(array_map(Input::int(...), is_array($chosen) ? $chosen : []));
        }

        if (count($ids) > ResultQuery::BULK_MAX) {
            throw ValidationException::withMessages(['ids' => Copy::get('HasilSeleksi.tooMany', ['max' => ResultQuery::BULK_MAX])]);
        }

        return $ids;
    }

    /**
     * One sentence per count above zero.
     *
     * @param  array<string, int>  $counts  by lang key
     */
    private static function sentences(array $counts): string
    {
        $parts = [];

        foreach ($counts as $key => $count) {
            if ($count > 0) {
                $parts[] = Copy::get('HasilSeleksi.'.$key, ['count' => $count]);
            }
        }

        return implode(' ', $parts);
    }

    /**
     * @return array<string, mixed>
     */
    private function listQuery(Request $request): array
    {
        $query = [];

        foreach (['q', 'filter', 'sort', 'per_page', 'page'] as $key) {
            $query[$key] = $request->query($key);
        }

        return array_filter($query, static fn (mixed $value): bool => $value !== null && $value !== '');
    }

    private function staff(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
