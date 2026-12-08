<?php

declare(strict_types=1);

namespace Modules\Profil\Controllers;

use App\Controllers\BaseController;
use App\Filters\StaffArea;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\HTTP\ResponseInterface;

class Profil extends BaseController
{
    /**
     * React page `Profil/Index`: own account data (read only; Admin Sekolah changes name and email) and
     * links to the password and two-step pages.
     */
    public function index(): ResponseInterface
    {
        $user   = auth()->user();
        $groups = config('AuthGroups')->groups;

        return Inertia::render('Profil/Index', [
            'title'       => lang('Akun.profileTitle'),
            'description' => lang('Akun.profileIntro'),
            'breadcrumbs' => [
                ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
                ['label' => lang('Akun.profileTitle')],
            ],
            'account' => [
                'name'       => $user->full_name ?: $user->username,
                'fullName'   => (string) $user->full_name,
                'username'   => (string) $user->username,
                'email'      => (string) $user->email,
                'lastActive' => $user->last_active === null ? null : tanggal_indo($user->last_active, true),
                'roles'      => array_map(static fn (string $group): string => $groups[$group]['title'] ?? $group, $user->getGroups() ?? []),
            ],
            'twoFactor' => [
                'enabled'  => service('twoFactor')->isEnabled((int) $user->id),
                'required' => StaffArea::roleRequiresTwoFactor($user),
            ],
            'links' => [
                'password'  => url_to('profil.kata-sandi'),
                'twoFactor' => url_to('profil.dua-langkah'),
            ],
        ], lang: ['Akun', 'Profil', 'App']);
    }
}
