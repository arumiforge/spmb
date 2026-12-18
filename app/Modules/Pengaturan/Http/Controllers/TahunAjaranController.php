<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Http\Controllers;

use App\Modules\Pengaturan\Actions\DeleteListItem;
use App\Modules\Pengaturan\Actions\SaveAcademicYear;
use App\Modules\Pengaturan\Actions\SetCurrentAcademicYear;
use App\Modules\Pengaturan\Data\AcademicYearData;
use App\Modules\Pengaturan\Enums\AcademicYearStatus;
use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Pengaturan\Models\AcademicYear;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Tahun ajaran" (`/pengaturan/tahun-ajaran`, permission `pengaturan.pendaftaran`, D-224): list, add, change, make
 * current, change status (prepared, active, archived) and delete when not in use. Every write goes through the
 * audited actions of the module.
 */
final class TahunAjaranController extends PendaftaranListController
{
    public function index(): Response
    {
        $title = Copy::get('PengaturanPendaftaran.years.title');

        return Inertia::render('Pengaturan/TahunAjaran', [
            'title' => $title,
            'description' => Copy::get('PengaturanPendaftaran.years.description'),
            'breadcrumbs' => Copy::crumbs($title),
            'years' => AcademicYear::query()->ordered()->get()
                ->map(static fn (AcademicYear $year): AcademicYearData => AcademicYearData::fromModel($year))->all(),
            'statusOptions' => array_map(
                static fn (AcademicYearStatus $status): array => ['value' => $status->value, 'label' => $status->label()],
                AcademicYearStatus::cases(),
            ),
            'suggestedCode' => $this->suggestedCode(),
        ]);
    }

    public function store(Request $request, SaveAcademicYear $save): RedirectResponse
    {
        return self::attempt(
            static fn (): AcademicYear => $save->handle(self::input($request)),
            'PengaturanPendaftaran.years.added',
            $this->back(),
        );
    }

    public function update(Request $request, AcademicYear $academicYear, SaveAcademicYear $save): RedirectResponse
    {
        return self::attempt(
            static fn (): AcademicYear => $save->handle(self::input($request), $academicYear),
            'PengaturanPendaftaran.years.saved',
            $this->back(),
        );
    }

    public function current(AcademicYear $academicYear, SetCurrentAcademicYear $set): RedirectResponse
    {
        return self::attempt(
            static fn (): AcademicYear => $set->handle($academicYear),
            'PengaturanPendaftaran.years.madeCurrent',
            $this->back(),
        );
    }

    public function status(Request $request, AcademicYear $academicYear, SaveAcademicYear $save): RedirectResponse
    {
        $request->validate(['status' => ['required', Rule::enum(AcademicYearStatus::class)]]);

        return self::attempt(
            static fn (): AcademicYear => $save->handle([
                'code' => $academicYear->code,
                'name' => $academicYear->name,
                'starts_on' => $academicYear->starts_on?->format('Y-m-d'),
                'ends_on' => $academicYear->ends_on?->format('Y-m-d'),
                'status' => $request->input('status'),
            ], $academicYear),
            'PengaturanPendaftaran.years.saved',
            $this->back(),
        );
    }

    public function destroy(AcademicYear $academicYear, DeleteListItem $delete): RedirectResponse
    {
        return self::attempt(
            static fn () => $delete->handle($academicYear),
            'PengaturanPendaftaran.years.deleted',
            $this->back(),
        );
    }

    private function back(): string
    {
        return route('pengaturan.tahun-ajaran', absolute: false);
    }

    /** The year after the newest one (`2028/2029` after `2027/2028`), or the coming school year when there is none. */
    private function suggestedCode(): string
    {
        $newest = AcademicYear::query()->ordered()->first();
        $start = $newest instanceof AcademicYear ? $newest->startYear() + 1 : (int) now()->addMonths(6)->format('Y');

        return $start.'/'.($start + 1);
    }
}
