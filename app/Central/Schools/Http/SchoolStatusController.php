<?php

declare(strict_types=1);

namespace App\Central\Schools\Http;

use App\Central\Models\School;
use App\Central\Schools\Copy;
use App\Central\Schools\SchoolChanges;
use App\Enums\SchoolStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Suspend, re-activate or archive a school (D-219): a status change only, audited in the central audit log. A
 * school still being provisioned has no status actions (it becomes active when its run finishes).
 */
final readonly class SchoolStatusController
{
    public function __construct(private SchoolChanges $changes) {}

    public function suspend(School $school): RedirectResponse
    {
        return $this->change($school, SchoolStatus::Suspended, 'suspended');
    }

    public function activate(School $school): RedirectResponse
    {
        return $this->change($school, SchoolStatus::Active, 'activated');
    }

    public function archive(School $school): RedirectResponse
    {
        return $this->change($school, SchoolStatus::Archived, 'archived');
    }

    private function change(School $school, SchoolStatus $to, string $message): RedirectResponse
    {
        Gate::authorize('update', $school);

        if (! SchoolChanges::allows($school, $to)) {
            Inertia::flash('error', Copy::get('statusRefused'));

            return redirect(SchoolController::path($school));
        }

        $this->changes->setStatus($school, $to);
        Inertia::flash('success', Copy::get($message, ['name' => $school->name]));

        return redirect(SchoolController::path($school));
    }
}
