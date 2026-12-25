<?php

declare(strict_types=1);

namespace App\Modules\Pengumuman\Http\Controllers\Hasil;

use App\Http\Frontend\Locales;
use App\Modules\Pengaturan\Forms\StandardFlow;
use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Pengaturan\Http\Support\SettingsForm;
use App\Modules\Pengumuman\Models\ResultOutcome;
use App\Modules\Pengumuman\Results\ResultOutcomes;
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
 * "Pengaturan → Hasil Seleksi" (`/pengaturan/hasil-seleksi`, permission `pengumuman.setujui`): the results a school
 * can give (rules in ResultOutcomes) and the note under every result (`results.note`). Whether parents see scores is
 * an option of the registration flow; this page says how it stands and links to it.
 */
final readonly class PengaturanHasilController
{
    private const string ROUTE = 'pengaturan.hasil-seleksi';

    /** Form field => setting. */
    private const array SETTINGS = ['note' => 'results.note'];

    public function __construct(private ResultOutcomes $outcomes, private SettingsForm $form) {}

    public function index(Request $request, ModuleManager $modules): Response
    {
        $title = Copy::get('HasilSeleksi.settings.title');

        return Inertia::render('Pengumuman/HasilSeleksi/Pengaturan', [
            'title' => $title,
            'description' => Copy::get('HasilSeleksi.settings.subtitle'),
            'breadcrumbs' => Copy::crumbs($title),
            'outcomes' => array_values(ResultOutcome::query()->ordered()->withCount('results')->get()
                ->map(static fn (ResultOutcome $outcome): array => [
                    'id' => $outcome->id,
                    'code' => $outcome->code,
                    'label' => (object) $outcome->label,
                    'placed' => $outcome->is_placed,
                    'active' => $outcome->is_active,
                    'used' => Input::int($outcome->getAttribute('results_count')),
                    'actions' => [
                        'update' => route(self::ROUTE.'.ubah', $outcome, absolute: false),
                        'toggle' => route(self::ROUTE.'.aktif', $outcome, absolute: false),
                        'delete' => route(self::ROUTE.'.hapus', $outcome, absolute: false),
                    ],
                ])->all()),
            'locales' => Locales::enabled(),
            'note' => (object) Arr::wrap($this->form->values(self::SETTINGS)['note'] ?? []),
            'scores' => $modules->isEnabled('tes') ? [
                'shown' => StandardFlow::option('announcement', 'show_scores'),
                'url' => $request->user()?->can('pengaturan.pendaftaran') === true ? route('pengaturan.alur', absolute: false) : null,
            ] : null,
            'limits' => ['label' => ResultOutcomes::LABEL_MAX, 'code' => ResultOutcomes::CODE_MAX],
            'actions' => [
                'store' => route(self::ROUTE.'.tambah', absolute: false),
                'reorder' => route(self::ROUTE.'.urutkan', absolute: false),
                'note' => route(self::ROUTE.'.catatan', absolute: false),
                'results' => route('hasil-seleksi', absolute: false),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->attempt(fn (): string => Copy::get('HasilSeleksi.settings.added', [
            'name' => $this->outcomes->create($this->fields($request))->labelIn('id'),
        ]));
    }

    public function update(Request $request, ResultOutcome $resultOutcome): RedirectResponse
    {
        return $this->attempt(fn (): string => Copy::get('HasilSeleksi.settings.saved', [
            'name' => $this->outcomes->update($resultOutcome, $this->fields($request))->labelIn('id'),
        ]));
    }

    public function toggle(Request $request, ResultOutcome $resultOutcome): RedirectResponse
    {
        $request->validate(['active' => ['required', 'boolean']]);
        $active = $request->boolean('active');

        return $this->attempt(fn (): string => Copy::get(
            $active ? 'HasilSeleksi.settings.activated' : 'HasilSeleksi.settings.deactivated',
            ['name' => $this->outcomes->setActive($resultOutcome, $active)->labelIn('id')],
        ));
    }

    public function destroy(ResultOutcome $resultOutcome): RedirectResponse
    {
        return $this->attempt(function () use ($resultOutcome): string {
            $this->outcomes->delete($resultOutcome);

            return Copy::get('HasilSeleksi.settings.deleted', ['name' => $resultOutcome->labelIn('id')]);
        });
    }

    public function reorder(Request $request): RedirectResponse
    {
        $request->validate(['ids' => ['required', 'array', 'max:200'], 'ids.*' => ['integer', 'distinct']]);
        $ids = array_values(array_map(Input::int(...), (array) $request->input('ids')));

        return $this->attempt(function () use ($ids): string {
            $this->outcomes->reorder($ids);

            return Copy::get('HasilSeleksi.settings.reordered');
        });
    }

    public function note(Request $request): RedirectResponse
    {
        return $this->attempt(function () use ($request): string {
            $this->form->save(self::SETTINGS, $request->only('note'));

            return Copy::get('HasilSeleksi.settings.noteSaved');
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function fields(Request $request): array
    {
        return ['label' => $request->input('label'), 'code' => $request->input('code'), 'is_placed' => $request->input('is_placed')];
    }

    /**
     * Runs one change and returns to the page with a toast. Messages of a field go back to the form.
     *
     * @param  Closure(): string  $change  returns the success text
     *
     * @throws ValidationException
     */
    private function attempt(Closure $change): RedirectResponse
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

        return to_route(self::ROUTE);
    }
}
