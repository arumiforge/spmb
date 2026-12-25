<?php

declare(strict_types=1);

namespace App\Modules\Tes\Http\Controllers\Nilai;

use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Tes\Models\TestComponent;
use App\Modules\Tes\Scores\ScoreComponents;
use App\Modules\Tes\Support\Input;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Komponen Nilai" (`/pengaturan/nilai`, permission `nilai.atur`; D-123, D-155): what the school scores in one
 * academic year (`?tahun=<id>`, the current year without it), in the order of the columns of the score sheet. The rules
 * are in ScoreComponents; a refusal of a whole row or of the order comes back as an error toast.
 */
final readonly class KomponenNilaiController
{
    /** What the form sends; the switch and the order have their own requests. */
    private const array FIELDS = ['name', 'code', 'kind', 'min_score', 'max_score', 'weight', 'grade_options'];

    public function __construct(private ScoreComponents $components) {}

    public function index(Request $request, KomponenNilaiPresenter $presenter): Response
    {
        return Inertia::render('Tes/NilaiKomponen', $presenter->props(Input::intOrNull($request->query('tahun'))));
    }

    public function store(Request $request): RedirectResponse
    {
        $year = $this->year($request);

        return $this->attempt($year->id, fn (): string => Copy::get('NilaiKomponen.added', [
            'name' => $this->components->create($year->id, self::fields($request))->name,
        ]));
    }

    public function reorder(Request $request): RedirectResponse
    {
        $year = $this->year($request);
        $request->validate(['ids' => ['required', 'array', 'max:500'], 'ids.*' => ['integer', 'distinct']]);
        $ids = array_values(array_map(static fn (mixed $id): int => Input::int($id), (array) $request->input('ids')));

        return $this->attempt($year->id, function () use ($year, $ids): string {
            $this->components->reorder($year->id, $ids);

            return Copy::get('NilaiKomponen.reordered');
        });
    }

    public function update(Request $request, TestComponent $testComponent): RedirectResponse
    {
        return $this->attempt($testComponent->academic_year_id, fn (): string => Copy::get('NilaiKomponen.saved', [
            'name' => $this->components->update($testComponent, self::fields($request))->name,
        ]));
    }

    public function toggle(Request $request, TestComponent $testComponent): RedirectResponse
    {
        $request->validate(['active' => ['required', 'boolean']]);
        $active = $request->boolean('active');

        return $this->attempt($testComponent->academic_year_id, fn (): string => Copy::get(
            $active ? 'NilaiKomponen.activated' : 'NilaiKomponen.deactivated',
            ['name' => $this->components->setActive($testComponent, $active)->name],
        ));
    }

    public function destroy(TestComponent $testComponent): RedirectResponse
    {
        return $this->attempt($testComponent->academic_year_id, function () use ($testComponent): string {
            $this->components->delete($testComponent);

            return Copy::get('NilaiKomponen.deleted', ['name' => $testComponent->name]);
        });
    }

    /** @return array<string, mixed> */
    private static function fields(Request $request): array
    {
        return array_combine(self::FIELDS, array_map($request->input(...), self::FIELDS));
    }

    /** The year whose list is changed: `?tahun=` of the action URL, else the current one. */
    private function year(Request $request): AcademicYear
    {
        $id = Input::intOrNull($request->query('tahun'));
        $year = $id === null ? AcademicYear::current() : AcademicYear::query()->find($id);
        abort_unless($year instanceof AcademicYear, 404);

        return $year;
    }

    /**
     * Runs one change and returns to the list of that year with a toast. Messages of a field go back to the form.
     *
     * @param  Closure(): string  $change  returns the success text
     *
     * @throws ValidationException
     */
    private function attempt(int $yearId, Closure $change): RedirectResponse
    {
        try {
            Inertia::flash('success', $change());
        } catch (ValidationException $exception) {
            $whole = Arr::only($exception->errors(), ['row', 'ids']);

            if ($whole === []) {
                throw $exception;
            }

            Inertia::flash('error', Input::string(Arr::first(Arr::flatten($whole))));
        }

        return to_route('pengaturan.tes.nilai', ['tahun' => $yearId]);
    }
}
