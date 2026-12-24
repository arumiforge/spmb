<?php

declare(strict_types=1);

namespace App\Modules\Tes\Http\Controllers\Peserta;

use App\Models\User;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Tes\Participants\ParticipantFilters;
use App\Modules\Tes\Participants\ParticipantList;
use App\Modules\Tes\Providers\TesServiceProvider;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Peserta Tes" (`/admin/tes/peserta`, permission `tes.kehadiran`, D-059, D-151): the current academic year's
 * applicants with a test seat, headed per session, or with `jadwal=belum` those without one. Read only: a seat is
 * changed on the applicant's schedule page, attendance is recorded from R15.
 */
final readonly class PesertaController
{
    public function __construct(private ParticipantList $list) {}

    public function __invoke(Request $request): Response
    {
        $year = AcademicYear::current();
        $filters = ParticipantFilters::fromRequest($request);
        $user = $request->user();
        $can = static fn (string $permission): bool => $user instanceof User && $user->can($permission);
        $title = (string) __('TesPeserta.title');
        $list = ['groups' => [], 'waiting' => [], 'pagination' => null];

        if ($year instanceof AcademicYear) {
            $canView = $can('pendaftar.view');
            $list = [
                ...$list,
                ...($filters->waiting
                    ? $this->list->waiting($year->id, $filters, $canView)
                    : $this->list->seated($year->id, $filters, $canView)),
            ];
        }

        // Search, wave and class count for both lists, so they stay when switching between them.
        $shared = array_filter([
            'cari' => $filters->search,
            'gelombang' => $filters->waveId,
            'kelas' => $filters->classTypeId,
        ]);

        return Inertia::render('Tes/Peserta', [
            'title' => $title,
            'description' => (string) __('TesPeserta.description'),
            'breadcrumbs' => [['label' => (string) __('TesPeserta.crumb')], ['label' => $title]],
            'hasYear' => $year instanceof AcademicYear,
            'showsWaiting' => $filters->waiting,
            'filters' => $filters->toArray(),
            'narrowed' => $filters->isNarrowed(),
            ...$list,
            'options' => $year instanceof AcademicYear ? $this->list->options($year->id, $filters->waiting) : null,
            'urls' => [
                'index' => route('tes.peserta', absolute: false),
                'seated' => route('tes.peserta', $shared, absolute: false),
                'waiting' => route('tes.peserta', ['jadwal' => ParticipantFilters::WAITING, ...$shared], absolute: false),
                'scheduling' => $can(TesServiceProvider::MANAGE) ? route('tes.penjadwalan', absolute: false) : null,
            ],
        ]);
    }
}
