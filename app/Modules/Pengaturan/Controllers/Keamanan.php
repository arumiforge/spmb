<?php

declare(strict_types=1);

namespace Modules\Pengaturan\Controllers;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Security policy (Super Admin): which roles must use two-step verification.
 */
class Keamanan extends BaseController
{
    /**
     * React page `Pengaturan/Keamanan`: one tick box per role of AuthGroups (D-130), with how many of its
     * users already use two-step verification.
     */
    public function index(): ResponseInterface
    {
        $db     = db_connect();
        $tables = config('Auth')->tables;
        $roles  = [];

        foreach (config('AuthGroups')->groups as $group => $info) {
            $total   = $db->table($tables['groups_users'])->where('group', $group)->countAllResults();
            $enabled = $db->table('user_two_factor')
                ->whereIn('user_id', static fn ($builder) => $builder->select('user_id')->from($tables['groups_users'])->where('group', $group))
                ->where('confirmed_at IS NOT NULL')
                ->countAllResults();

            $roles[] = [
                'key'         => $group,
                'title'       => $info['title'],
                'description' => $info['description'],
                'enabled'     => $enabled,
                'total'       => $total,
            ];
        }

        return Inertia::render('Pengaturan/Keamanan', [
            'title'       => lang('Pengaturan.securityTitle'),
            'description' => lang('Pengaturan.securityIntro'),
            'breadcrumbs' => [
                ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
                ['label' => lang('App.navSettings')],
                ['label' => lang('Pengaturan.securityTitle')],
            ],
            'roles'    => $roles,
            'required' => array_values(array_intersect(array_keys(config('AuthGroups')->groups), (array) setting('TwoFactor.requiredRoles'))),
            'action'   => url_to('pengaturan.keamanan'),
        ], lang: ['Pengaturan', 'App']);
    }

    public function update(): RedirectResponse
    {
        $groups   = array_keys(config('AuthGroups')->groups);
        $selected = array_values(array_intersect($groups, (array) $this->request->getPost('roles')));
        $old      = (array) setting('TwoFactor.requiredRoles');

        setting('TwoFactor.requiredRoles', $selected);
        service('audit')->log('settings_updated', 'settings', 'TwoFactor', ['requiredRoles' => $old], ['requiredRoles' => $selected], 'Kebijakan verifikasi dua langkah diubah');

        return redirect()->route('pengaturan.keamanan')->with('message', lang('Pengaturan.securitySaved'));
    }
}
