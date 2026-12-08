<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Controllers\Errors;
use App\Libraries\Inertia\Inertia;
use App\Libraries\SetupChecklist;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Pendaftaran\Services\RegistrationStats;

class Dashboard extends BaseController
{
    public function index(): string
    {
        $user = auth()->user();

        return view('admin/dashboard', [
            'title'       => 'Dasbor',
            'subtitle'    => 'Selamat datang, ' . ($user->full_name ?: $user->username) . '.',
            'breadcrumbs' => [['label' => 'Dasbor']],
            'user'        => $user,
            'roles'       => array_map(
                static fn (string $group): string => config('AuthGroups')->groups[$group]['title'] ?? $group,
                $user->getGroups(),
            ),
            'twoFactorOn' => service('twoFactor')->isEnabled((int) $user->id),
            // Registration counts while the Pendaftaran module is on (null otherwise).
            'stats'       => service('modules')->isEnabled('Pendaftaran') ? (new RegistrationStats())->summary() : null,
            'canViewList' => $user->can('pendaftar.view'),
            // "Persiapan sistem" (D-099) for the people who set the system up, with only the steps they can fix.
            'setup' => $user->can('pengaturan.sekolah') || $user->can('sistem.server') ? (new SetupChecklist())->steps($user) : [],
        ]);
    }

    /**
     * React preview of the dashboard through Inertia (overhaul stage 1, `App/Dashboard`).
     */
    public function preview(): ResponseInterface
    {
        $user = auth()->user();

        return Inertia::render('App/Dashboard', [
            'title'       => lang('App.dashboard'),
            'breadcrumbs' => [['label' => lang('App.dashboard')]],
            'greeting'    => 'Selamat datang, ' . ($user->full_name ?: $user->username) . '.',
            'stats'       => static function (): array {
                if (! service('modules')->isEnabled('Pendaftaran')) {
                    return [];
                }

                $summary = (new RegistrationStats())->summary();

                return [
                    ['label' => 'Pendaftar tahun ini', 'value' => $summary['total']],
                    ['label' => 'Daftar hari ini', 'value' => $summary['today']],
                    ['label' => 'Berkas lengkap', 'value' => $summary['complete']],
                    ['label' => 'Mungkin ganda', 'value' => $summary['duplicates']],
                ];
            },
        ], lang: ['App']);
    }

    /**
     * Shown when a page needs a permission the user does not have.
     */
    public function denied(): ResponseInterface|string
    {
        // From a React page (Inertia visit) the answer is the React error page with the same status.
        if (Inertia::isInertiaRequest()) {
            return Errors::inertia(403);
        }

        $this->response->setStatusCode(403);

        return view('admin/denied', [
            'title'       => lang('App.deniedTitle'),
            'breadcrumbs' => [['label' => 'Dasbor', 'url' => 'admin'], ['label' => 'Akses Ditolak']],
        ]);
    }
}
