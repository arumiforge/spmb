<?php

declare(strict_types=1);

namespace App\Auth\Http\Controllers;

use App\Auth\Accounts;
use App\Http\Frontend\Translations;
use App\Models\User;
use App\Modules\Pengaturan\Checklist\SetupChecklist;
use App\Modules\Pengaturan\Data\ChecklistData;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The staff home page of a school (`/dasbor`): a welcome and, for staff who set up the school, the setup checklist
 * (D-227), until the dashboard module (a later stage) fills it.
 */
final class DasborController
{
    public function __invoke(Request $request, SetupChecklist $checklist): Response
    {
        $user = Accounts::current();
        $setup = $user instanceof User ? ChecklistData::for($checklist, $user) : null;

        if ($setup instanceof ChecklistData) {
            Translations::share($request, 'PengaturanChecklist');
        }

        return Inertia::render('Dasbor', [
            'title' => __('Akun.dasborTitle'),
            'name' => $user === null ? '' : $user->name,
            'checklist' => $setup,
        ]);
    }
}
