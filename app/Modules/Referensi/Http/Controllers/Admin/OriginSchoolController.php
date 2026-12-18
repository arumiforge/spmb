<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Http\Controllers\Admin;

use App\Modules\Referensi\Actions\ActivateOriginSchool;
use App\Modules\Referensi\Actions\CreateOriginSchool;
use App\Modules\Referensi\Actions\DeactivateOriginSchool;
use App\Modules\Referensi\Actions\ListOriginSchools;
use App\Modules\Referensi\Actions\UpdateOriginSchool;
use App\Modules\Referensi\Data\OptionData;
use App\Modules\Referensi\Enums\SchoolLevel;
use App\Modules\Referensi\Enums\SchoolStatus;
use App\Modules\Referensi\Http\Requests\OriginSchoolRequest;
use App\Modules\Referensi\Models\OriginSchoolLocal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The school's own list of origin schools (`/admin/referensi/sekolah`, permission `referensi.kelola`): list, add,
 * edit, deactivate and reactivate. Rows are never deleted.
 */
final class OriginSchoolController
{
    public function index(Request $request, ListOriginSchools $list): Response
    {
        return Inertia::render('Referensi/Sekolah', [
            'title' => __('Referensi.title'),
            'description' => __('Referensi.intro'),
            'breadcrumbs' => [
                ['label' => __('Referensi.crumb')],
            ],
            'schools' => $list->handle($request),
            'levels' => array_map(
                static fn (SchoolLevel $level): OptionData => new OptionData($level->value, $level->label()),
                SchoolLevel::cases(),
            ),
            'statuses' => array_map(
                static fn (SchoolStatus $status): OptionData => new OptionData($status->value, $status->label()),
                SchoolStatus::cases(),
            ),
        ]);
    }

    public function store(OriginSchoolRequest $request, CreateOriginSchool $create): RedirectResponse
    {
        $school = $create->handle($request->toInput());

        return $this->back('created', $school);
    }

    public function update(OriginSchoolRequest $request, OriginSchoolLocal $sekolah, UpdateOriginSchool $update): RedirectResponse
    {
        $school = $update->handle($sekolah, $request->toInput());

        return $this->back('updated', $school);
    }

    public function deactivate(OriginSchoolLocal $sekolah, DeactivateOriginSchool $deactivate): RedirectResponse
    {
        return $this->back('deactivated', $deactivate->handle($sekolah));
    }

    public function activate(OriginSchoolLocal $sekolah, ActivateOriginSchool $activate): RedirectResponse
    {
        return $this->back('activated', $activate->handle($sekolah));
    }

    private function back(string $message, OriginSchoolLocal $school): RedirectResponse
    {
        Inertia::flash('success', strtr((string) __('Referensi.'.$message), ['{0}' => $school->name]));

        return back(fallback: route('referensi.sekolah.index'));
    }
}
