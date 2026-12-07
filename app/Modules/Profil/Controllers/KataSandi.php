<?php

declare(strict_types=1);

namespace Modules\Profil\Controllers;

use App\Controllers\Auth\LoginController;
use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Shield\Authentication\Passwords;

/**
 * Change own password. Also the page users are sent to when an admin reset
 * their password (forced change).
 */
class KataSandi extends BaseController
{
    /**
     * React page `Profil/KataSandi` inside the admin shell (D-142).
     */
    public function index(): ResponseInterface
    {
        $user = auth()->user();

        return Inertia::render('Profil/KataSandi', [
            'title'       => lang('Akun.passwordTitle'),
            'description' => lang('Akun.passwordIntro'),
            'breadcrumbs' => [
                ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
                ['label' => lang('Akun.profileTitle'), 'url' => site_url('admin/profil')],
                ['label' => lang('Akun.passwordTitle')],
            ],
            'forced' => $user->requiresPasswordReset(),
            'action' => url_to('profil.kata-sandi'),
            'cancel' => url_to('profil'),
        ], lang: ['Akun', 'App']);
    }

    public function update(): RedirectResponse
    {
        $user = auth()->user();

        $rules = [
            'current_password' => ['label' => lang('Akun.currentPassword'), 'rules' => 'required'],
            'password'         => [
                'label' => lang('Akun.newPassword'),
                'rules' => ['required', Passwords::getMaxLengthRule(), 'strong_password[]'],
            ],
            'password_confirm' => [
                'label'  => lang('Akun.confirmPassword'),
                'rules'  => 'required|matches[password]',
                'errors' => ['matches' => lang('Akun.passwordMismatch')],
            ],
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        if (! service('passwords')->verify((string) $this->request->getPost('current_password'), (string) $user->password_hash)) {
            return redirect()->back()->with('errors', ['current_password' => lang('Akun.passwordWrong')]);
        }

        $user->setPassword((string) $this->request->getPost('password'));
        model(UserModel::class)->save($user);
        $user->undoForcePasswordReset();

        service('audit')->log('password_changed', 'users', (int) $user->id, null, null, 'Kata sandi diganti oleh pemilik akun');

        // The profile page is still a PHP view: a full page visit for the React form (LoginController::fullVisit).
        return LoginController::fullVisit(redirect()->route('profil')->with('message', lang('Akun.passwordSaved')));
    }
}
