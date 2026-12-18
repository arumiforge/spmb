<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Http\Controllers;

use App\Modules\Pengaturan\Actions\DeleteListItem;
use App\Modules\Pengaturan\Actions\SaveRegistrationWave;
use App\Modules\Pengaturan\Actions\SetListItemActive;
use App\Modules\Pengaturan\Data\RegistrationWaveData;
use App\Modules\Pengaturan\Enums\QuotaMode;
use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Pengaturan\Support\SchoolTime;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Gelombang pendaftaran" (`/pengaturan/gelombang`, permission `pengaturan.pendaftaran`, D-121, D-224): the waves of
 * one academic year (`?tahun=<id>`, the current year by default). Times are typed and shown in the school's time zone
 * and stored as UTC (SaveRegistrationWave); the status (not open yet, open, closed, finished) is worked out at the
 * time of the request.
 */
final class GelombangController extends PendaftaranListController
{
    /** Translated columns of a wave. */
    private const array TRANSLATED = ['name', 'description'];

    /** Short names of the school time zones (SettingsCatalogue::TIMEZONES). */
    private const array ZONE_NAMES = ['Asia/Jakarta' => 'WIB', 'Asia/Makassar' => 'WITA', 'Asia/Jayapura' => 'WIT'];

    public function index(Request $request, SchoolTime $time): Response
    {
        $title = Copy::get('PengaturanPendaftaran.waves.title');
        $years = AcademicYear::query()->ordered()->get();
        $selected = $years->firstWhere('id', $request->integer('tahun'))
            ?? $years->firstWhere('is_current', true)
            ?? $years->first();
        $now = now();
        $zone = $time->zone();

        return Inertia::render('Pengaturan/Gelombang', [
            'title' => $title,
            'description' => Copy::get('PengaturanPendaftaran.waves.description'),
            'breadcrumbs' => Copy::crumbs($title),
            'years' => $years->map(static fn (AcademicYear $year): array => [
                'id' => $year->id,
                'code' => $year->code,
                'name' => $year->name,
                'isCurrent' => $year->is_current,
            ])->all(),
            'selectedYearId' => $selected?->id,
            'waves' => $selected instanceof AcademicYear
                ? RegistrationWave::query()->where('academic_year_id', $selected->id)->ordered()->get()
                    ->map(static fn (RegistrationWave $wave): RegistrationWaveData => RegistrationWaveData::fromModel($wave, $time, $now))->all()
                : [],
            'quotaModeOptions' => array_map(
                static fn (QuotaMode $mode): array => ['value' => $mode->value, 'label' => $mode->label()],
                QuotaMode::cases(),
            ),
            'timezone' => ['zone' => $zone, 'short' => self::ZONE_NAMES[$zone] ?? $zone],
            'yearsUrl' => route('pengaturan.tahun-ajaran', absolute: false),
        ]);
    }

    public function store(Request $request, SaveRegistrationWave $save): RedirectResponse
    {
        $data = self::input($request, self::TRANSLATED);

        return self::attempt(
            static fn (): RegistrationWave => $save->handle($data),
            'PengaturanPendaftaran.waves.added',
            $this->back($data['academic_year_id'] ?? null),
            self::TRANSLATED,
        );
    }

    public function update(Request $request, RegistrationWave $wave, SaveRegistrationWave $save): RedirectResponse
    {
        return self::attempt(
            static fn (): RegistrationWave => $save->handle(self::input($request, self::TRANSLATED), $wave),
            'PengaturanPendaftaran.waves.saved',
            $this->back($wave->academic_year_id),
            self::TRANSLATED,
        );
    }

    public function active(Request $request, RegistrationWave $wave, SetListItemActive $set): RedirectResponse
    {
        $request->validate(['active' => ['required', 'boolean']]);

        return self::attempt(
            static fn (): mixed => $set->handle($wave, $request->boolean('active')),
            $request->boolean('active') ? 'PengaturanPendaftaran.waves.activated' : 'PengaturanPendaftaran.waves.deactivated',
            $this->back($wave->academic_year_id),
        );
    }

    public function destroy(RegistrationWave $wave, DeleteListItem $delete): RedirectResponse
    {
        return self::attempt(
            static fn () => $delete->handle($wave),
            'PengaturanPendaftaran.waves.deleted',
            $this->back($wave->academic_year_id),
        );
    }

    private function back(mixed $yearId): string
    {
        return route('pengaturan.gelombang', is_numeric($yearId) ? ['tahun' => (int) $yearId] : [], false);
    }
}
