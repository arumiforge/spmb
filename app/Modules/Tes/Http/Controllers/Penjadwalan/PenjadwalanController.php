<?php

declare(strict_types=1);

namespace App\Modules\Tes\Http\Controllers\Penjadwalan;

use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Pengaturan\Support\SchoolTime;
use App\Modules\Tes\Scheduling\AllocateTestSeats;
use App\Modules\Tes\Scheduling\AutoScheduler;
use App\Modules\Tes\Scheduling\LastRun;
use App\Platform\Settings\Contracts\SchoolSettings;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Penjadwalan Otomatis" (D-059, D-060): choose a wave (or all) and a start date, see what would happen (`?lihat=1`,
 * nothing saved), then run it as a queued job (AllocateTestSeats) that checks everything again (D-151). Access:
 * `can:tes.atur` on the routes.
 */
final class PenjadwalanController
{
    public function index(Request $request, AutoScheduler $scheduler, SchoolSettings $settings): Response
    {
        $year = AcademicYear::current();
        $choice = $this->choice($request, $year, strict: false);
        $preview = null;

        if ($year instanceof AcademicYear && $request->boolean('lihat')) {
            $result = $scheduler->preview($year->id, $choice['wave'], $choice['from']);
            $preview = [
                'waves' => $result['waves'],
                'placed' => $result['plan']->placedCount(),
                'leftOver' => $result['plan']->leftOverCount(),
            ];
        }

        return Inertia::render('Tes/Penjadwalan', [
            'title' => __('TesPenjadwalan.alloc.title'),
            'description' => __('TesPenjadwalan.alloc.intro'),
            'breadcrumbs' => [['label' => __('TesPenjadwalan.alloc.title')]],
            'hasYear' => $year instanceof AcademicYear,
            'waves' => $year instanceof AcademicYear
                ? RegistrationWave::query()->where('academic_year_id', $year->id)->orderBy('number')->get(['id', 'name'])
                    ->map(static fn (RegistrationWave $wave): array => ['id' => $wave->id, 'name' => $wave->name])->values()->all()
                : [],
            'filters' => [
                'gelombang' => $choice['wave'],
                'mulai' => $choice['from'],
            ],
            'preview' => $preview,
            'rules' => [
                'statuses' => array_values(array_filter(array_map(
                    static fn (mixed $status): ?string => is_string($status) ? RegistrationStatus::tryFrom($status)?->label() : null,
                    (array) $settings->get('tes.eligible_statuses'),
                ))),
                'completeDocuments' => (bool) $settings->get('tes.require_complete_documents'),
            ],
            'lastRun' => LastRun::get(),
            'sessionsUrl' => Route::has('tes.sesi') ? route('tes.sesi') : url('/admin/tes/sesi'),
            'generatorUrl' => route('tes.sesi.buat-banyak'),
            'indexUrl' => route('tes.penjadwalan'),
            'runUrl' => route('tes.penjadwalan.run'),
        ]);
    }

    public function run(Request $request): RedirectResponse
    {
        $year = AcademicYear::current();

        if (! $year instanceof AcademicYear) {
            Inertia::flash('error', __('TesPenjadwalan.alloc.noYear'));

            return back();
        }

        $choice = $this->choice($request, $year, strict: true);
        $waveName = $choice['wave'] === null ? null : RegistrationWave::query()->whereKey($choice['wave'])->value('name');

        LastRun::start(is_string($waveName) ? $waveName : null, $choice['from']);
        dispatch(new AllocateTestSeats($year->id, $choice['wave'], $choice['from']));
        Inertia::flash('success', __('TesPenjadwalan.alloc.started'));

        return to_route('tes.penjadwalan', array_filter([
            'gelombang' => $choice['wave'],
            'mulai' => $choice['from'],
        ], static fn (mixed $value): bool => $value !== null));
    }

    /**
     * The wave (null = all) and start date of the request. Not strict (the page): a wrong value falls back to the
     * default. Strict (the run): a wrong value is a validation error.
     *
     * @return array{wave: int|null, from: string}
     */
    private function choice(Request $request, ?AcademicYear $year, bool $strict): array
    {
        $rules = [
            'gelombang' => ['nullable', 'integer', Rule::exists('tenant.registration_waves', 'id')->where('academic_year_id', $year->id ?? 0)],
            'mulai' => ['nullable', 'date_format:Y-m-d'],
        ];
        $messages = [
            'gelombang.*' => __('TesPenjadwalan.alloc.errors.wave'),
            'mulai.*' => __('TesPenjadwalan.alloc.errors.date'),
        ];

        if ($strict) {
            $data = $request->validate($rules, $messages);
        } else {
            $validator = validator($request->only(['gelombang', 'mulai']), $rules);
            $data = $validator->fails() ? [] : $validator->validated();
        }

        $wave = $data['gelombang'] ?? null;
        $from = $data['mulai'] ?? null;

        return [
            'wave' => is_numeric($wave) ? (int) $wave : null,
            'from' => is_string($from) && $from !== '' ? $from : $this->tomorrow(),
        ];
    }

    private function tomorrow(): string
    {
        return CarbonImmutable::now(resolve(SchoolTime::class)->zone())->addDay()->toDateString();
    }
}
