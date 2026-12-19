<?php

declare(strict_types=1);

namespace App\Modules\Tes\Http\Controllers\Penjadwalan;

use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Pengaturan\Support\SchoolTime;
use App\Modules\Tes\Models\TestRoom;
use App\Modules\Tes\Scheduling\GeneratorInput;
use App\Modules\Tes\Scheduling\SessionGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Buat Banyak Sesi" (D-059): the form, the preview (POST, then the form page shows it; nothing is saved) and the
 * creation, which checks every session again on fresh data (D-151). Access: `can:tes.atur` on the routes.
 */
final class SesiBuatBanyakController
{
    /** Session key that carries the checked input from "Lihat pratinjau" to the page that shows the preview. */
    private const string PREVIEW_KEY = 'tes.buat-banyak.pratinjau';

    public function create(Request $request, SessionGenerator $generator): Response
    {
        $stored = $request->session()->get(self::PREVIEW_KEY);
        $input = is_array($stored) ? GeneratorInput::fromArray($stored) : null;
        $title = __('TesPenjadwalan.generator.title');

        return Inertia::render('Tes/SesiBuatBanyak', [
            'title' => $title,
            'description' => __('TesPenjadwalan.generator.intro'),
            'breadcrumbs' => [
                ['label' => __('TesPenjadwalan.crumbSessions'), 'url' => $this->sessionsUrl()],
                ['label' => $title],
            ],
            'hasYear' => AcademicYear::current() instanceof AcademicYear,
            'rooms' => TestRoom::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'name', 'capacity'])
                ->map(static fn (TestRoom $room): array => ['id' => $room->id, 'name' => $room->name, 'capacity' => $room->capacity])
                ->all(),
            'waves' => $this->waves(),
            'defaults' => $input instanceof GeneratorInput ? $input->toArray() : $this->defaults(),
            'preview' => $input instanceof GeneratorInput ? $generator->preview($input) : null,
            'limits' => [
                'days' => SessionGenerator::MAX_DAYS,
                'slots' => SessionGenerator::MAX_SLOTS,
                'sessions' => SessionGenerator::MAX_SESSIONS,
            ],
            'defaultPrefix' => SessionGenerator::DEFAULT_PREFIX,
            'sessionsUrl' => $this->sessionsUrl(),
            'previewUrl' => route('tes.sesi.buat-banyak.pratinjau'),
            'storeUrl' => route('tes.sesi.buat-banyak.store'),
        ]);
    }

    public function preview(GenerateSessionsRequest $request): RedirectResponse
    {
        $request->session()->flash(self::PREVIEW_KEY, $request->generatorInput()->toArray());

        return to_route('tes.sesi.buat-banyak');
    }

    public function store(GenerateSessionsRequest $request, SessionGenerator $generator): RedirectResponse
    {
        $count = $generator->create($request->generatorInput());
        Inertia::flash('success', __('TesPenjadwalan.generator.created', ['count' => number_format($count, 0, ',', '.')]));

        return redirect()->to($this->sessionsUrl());
    }

    private function sessionsUrl(): string
    {
        return Route::has('tes.sesi') ? route('tes.sesi') : url('/admin/tes/sesi');
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    private function waves(): array
    {
        $year = AcademicYear::current();

        if (! $year instanceof AcademicYear) {
            return [];
        }

        return array_values(RegistrationWave::query()
            ->where('academic_year_id', $year->id)
            ->orderBy('number')
            ->get(['id', 'name'])
            ->map(static fn (RegistrationWave $wave): array => ['id' => $wave->id, 'name' => $wave->name])
            ->values()
            ->all());
    }

    /**
     * @return array{date_from: string, date_to: string, weekdays: list<int>, slots: list<array{start: string, end: string}>, rooms: list<int>, wave_id: null, label: string}
     */
    private function defaults(): array
    {
        $tomorrow = CarbonImmutable::now(resolve(SchoolTime::class)->zone())->addDay();

        return [
            'date_from' => $tomorrow->toDateString(),
            'date_to' => $tomorrow->addDays(6)->toDateString(),
            'weekdays' => [1, 2, 3, 4, 5, 6],
            'slots' => [['start' => '08:00', 'end' => '10:00']],
            'rooms' => [],
            'wave_id' => null,
            'label' => SessionGenerator::DEFAULT_PREFIX,
        ];
    }
}
