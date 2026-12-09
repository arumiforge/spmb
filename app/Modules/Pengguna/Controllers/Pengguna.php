<?php

declare(strict_types=1);

namespace Modules\Pengguna\Controllers;

use App\Controllers\BaseController;
use App\Libraries\DataTable\TableParams;
use App\Libraries\Inertia\Inertia;
use App\Models\UserModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Shield\Entities\User;

/**
 * Staff account management: list, create, edit, roles, deactivate, reset
 * password and reset two-step verification.
 *
 * Super Admin accounts and the Super Admin role can only be managed with the
 * pengguna.kelola-admin permission (Super Admin). Admin Sekolah may manage
 * other Admin Sekolah accounts (D-024).
 */
class Pengguna extends BaseController
{
    /**
     * Roles that need pengguna.kelola-admin to assign or manage.
     */
    public const PROTECTED_ROLES = ['superadmin'];

    private UserModel $users;

    public function __construct()
    {
        $this->users = model(UserModel::class);
    }

    /**
     * React page `Pengguna/Index`: DataTable with search, role and status filters (TableParams), roles as
     * badges.
     */
    public function index(): ResponseInterface
    {
        $groups = config('AuthGroups')->groups;
        $tables = config('Auth')->tables;
        $table  = TableParams::make()
            ->sortable(['nama' => 'users.full_name', 'username' => 'users.username', 'terakhir' => 'users.last_active'], default: 'nama')
            ->searchable(['users.full_name', 'users.username', 'idn.secret'])
            ->filter('peran', static function ($query, $role) use ($tables): void {
                $query->whereIn('users.id', static fn ($sub) => $sub->select('user_id')->from($tables['groups_users'])->where('group', $role));
            }, array_keys($groups))
            ->filter('status', static function ($query, $status): void {
                if ($status === 'aktif') {
                    $query->groupStart()->where('users.status IS NULL')->orWhere('users.status !=', 'banned')->groupEnd();
                } else {
                    $query->where('users.status', 'banned');
                }
            }, ['aktif', 'nonaktif'])
            ->tiebreaker('users.id')
            ->fromRequest($this->request);

        $me = (int) auth()->id();

        return Inertia::render('Pengguna/Index', [
            'title'       => lang('Pengguna.listTitle'),
            'description' => lang('Pengguna.listIntro'),
            'breadcrumbs' => [
                ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
                ['label' => lang('Pengguna.listTitle')],
            ],
            'users' => function () use ($table, $tables, $groups, $me): array {
                $builder = $this->users
                    ->select('users.*')
                    ->join($tables['identities'] . ' AS idn', "idn.user_id = users.id AND idn.type = 'email_password'", 'left');
                $result = $table->paginate($builder);
                $ids    = array_map(static fn (User $u): int => (int) $u->id, $result['data']);
                $twoFa  = $ids === [] ? [] : array_map('intval', array_column(db_connect()->table('user_two_factor')->select('user_id')
                    ->whereIn('user_id', $ids)->where('confirmed_at IS NOT NULL')->get()->getResultArray(), 'user_id'));

                $result['data'] = array_map(static fn (User $u): array => [
                    'id'         => (int) $u->id,
                    'name'       => $u->full_name ?: $u->username,
                    'username'   => (string) $u->username,
                    'email'      => (string) $u->email,
                    'roles'      => array_map(static fn (string $g): array => ['key' => $g, 'title' => $groups[$g]['title'] ?? $g], $u->getGroups() ?? []),
                    'active'     => ! $u->isBanned(),
                    'twoFactor'  => in_array((int) $u->id, $twoFa, true),
                    'lastActive' => $u->last_active === null ? null : tanggal_indo($u->last_active),
                    'self'       => (int) $u->id === $me,
                    'editUrl'    => url_to('pengguna.ubah', $u->id),
                ], $result['data']);

                return $result;
            },
            'roles'     => array_map(static fn (string $key, array $group): array => ['value' => $key, 'label' => $group['title']], array_keys($groups), $groups),
            'canCreate' => auth()->user()->can('pengguna.create'),
            'canEdit'   => auth()->user()->can('pengguna.edit'),
            'createUrl' => url_to('pengguna.tambah'),
        ], lang: ['Pengguna', 'App']);
    }

    /**
     * React page `Pengguna/Form` for a new account.
     */
    public function new(): ResponseInterface
    {
        return $this->form(null);
    }

    public function create(): RedirectResponse
    {
        $roles = $this->postedRoles();

        if (! $this->validate($this->rules(null))) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if ($roles === null) {
            return redirect()->back()->withInput()->with('errors', ['roles' => lang('Pengguna.rolesRequired')]);
        }

        $interview = $this->postedInterview();

        if ($interview === false) {
            return redirect()->back()->withInput()->with('errors', ['wawancara' => lang('Pengguna.interviewInvalid')]);
        }

        $password = self::temporaryPassword();
        $user     = new User([
            'username'  => strtolower(trim((string) $this->request->getPost('username'))),
            'email'     => strtolower(trim((string) $this->request->getPost('email'))),
            'full_name' => trim((string) $this->request->getPost('full_name')),
            'password'  => $password,
        ]);

        $this->users->save($user);
        $user = $this->users->findById($this->users->getInsertID());
        $user->syncGroups(...$roles);
        $user->activate();
        $user->forcePasswordReset();

        service('audit')->log('user_roles_changed', 'users', (int) $user->id, ['roles' => []], ['roles' => $roles], 'Peran pengguna baru diatur');
        $this->saveInterview($user, $interview);

        return redirect()->route('pengguna.ubah', [$user->id])
            ->with('message', lang('Pengguna.created', [$user->full_name]))
            ->with('temp_password', $password);
    }

    /**
     * React page `Pengguna/Form` for an existing account, with its account actions.
     */
    public function edit(int $id): RedirectResponse|ResponseInterface
    {
        $target = $this->findManageable($id);

        if ($target instanceof RedirectResponse) {
            return $target;
        }

        return $this->form($target);
    }

    public function update(int $id): RedirectResponse
    {
        $target = $this->findManageable($id);

        if ($target instanceof RedirectResponse) {
            return $target;
        }

        if (! $this->validate($this->rules((int) $target->id))) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $isSelf = (int) $target->id === (int) auth()->id();
        $roles  = $isSelf ? $target->getGroups() : $this->postedRoles($target->getGroups() ?? []);

        if ($roles === null || $roles === []) {
            return redirect()->back()->withInput()->with('errors', ['roles' => lang('Pengguna.rolesRequired')]);
        }

        $before = $target->getGroups() ?? [];

        // Never leave the system without an active Super Admin.
        if (in_array('superadmin', $before, true) && ! in_array('superadmin', $roles, true) && self::activeSuperAdmins() <= 1) {
            return redirect()->back()->withInput()->with('errors', ['roles' => lang('Pengguna.lastSuperAdmin')]);
        }

        $interview = $isSelf ? null : $this->postedInterview();

        if ($interview === false) {
            return redirect()->back()->withInput()->with('errors', ['wawancara' => lang('Pengguna.interviewInvalid')]);
        }

        $target->fill([
            'username'  => strtolower(trim((string) $this->request->getPost('username'))),
            'email'     => strtolower(trim((string) $this->request->getPost('email'))),
            'full_name' => trim((string) $this->request->getPost('full_name')),
        ]);

        $this->users->save($target);

        sort($before);
        sort($roles);

        if ($before !== $roles) {
            $target->syncGroups(...$roles);
            service('audit')->log('user_roles_changed', 'users', (int) $target->id, ['roles' => $before], ['roles' => $roles], 'Peran pengguna diubah');
        }

        if ($interview !== null) {
            $this->saveInterview($target, $interview);
        }

        return redirect()->route('pengguna.ubah', [$target->id])->with('message', lang('Pengguna.updated'));
    }

    /**
     * Props of the add/edit page.
     */
    private function form(?User $target): ResponseInterface
    {
        $isSelf = $target !== null && (int) $target->id === (int) auth()->id();
        $name   = $target === null ? '' : ($target->full_name ?: $target->username);
        $crumbs = [
            ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
            ['label' => lang('Pengguna.listTitle'), 'url' => url_to('pengguna')],
            ['label' => $target === null ? lang('Pengguna.addCrumb') : lang('Pengguna.editCrumb')],
        ];

        return Inertia::render('Pengguna/Form', [
            'title'       => $target === null ? lang('Pengguna.addTitle') : lang('Pengguna.editTitle'),
            'description' => $target === null ? lang('Pengguna.addIntro') : $name,
            'breadcrumbs' => $crumbs,
            'user'        => $target === null ? null : [
                'id'        => (int) $target->id,
                'name'      => $name,
                'fullName'  => (string) $target->full_name,
                'username'  => (string) $target->username,
                'email'     => (string) $target->email,
                'active'    => ! $target->isBanned(),
                'twoFactor' => service('twoFactor')->isEnabled((int) $target->id),
                'self'      => $isSelf,
            ],
            // Super Admin is only offered to holders of pengguna.kelola-admin (and shown on accounts that have it).
            'roleOptions' => array_values(array_filter(
                $this->roleOptions(),
                static fn (array $role): bool => ! $role['locked'] || in_array($role['key'], $target?->getGroups() ?? [], true),
            )),
            'selected'     => $target?->getGroups() ?? [],
            'interview'    => $target === null ? '' : self::interviewLevel($target),
            'tempPassword' => session()->getFlashdata('temp_password'),
            'links'        => [
                'save'           => $target === null ? url_to('pengguna.tambah') : url_to('pengguna.ubah', $target->id),
                'back'           => url_to('pengguna'),
                'deactivate'     => $target === null ? null : url_to('pengguna.nonaktifkan', $target->id),
                'activate'       => $target === null ? null : url_to('pengguna.aktifkan', $target->id),
                'resetPassword'  => $target === null ? null : url_to('pengguna.reset-sandi', $target->id),
                'resetTwoFactor' => $target === null ? null : url_to('pengguna.reset-dua-langkah', $target->id),
            ],
        ], lang: ['Pengguna', 'App']);
    }

    /**
     * Interview access of a user (D-126, D-130): '' none, 'view' read only, 'edit' read and fill in.
     */
    public static function interviewLevel(User $user): string
    {
        $permissions = $user->getPermissions() ?? [];

        return match (true) {
            in_array('wawancara.edit', $permissions, true) => 'edit',
            in_array('wawancara.view', $permissions, true) => 'view',
            default                                        => '',
        };
    }

    /**
     * The interview level from the form: null when not sent, false when not a known level.
     */
    private function postedInterview(): false|string|null
    {
        $level = $this->request->getPost('wawancara');

        if ($level === null) {
            return null;
        }

        return in_array($level, ['', 'view', 'edit'], true) ? $level : false;
    }

    /**
     * Grants the interview permission per user, never through a role (AuthGroups::PER_USER_SCOPES):
     * `edit` always comes with `view`.
     */
    private function saveInterview(User $user, ?string $level): void
    {
        $before = self::interviewLevel($user);

        if ($level === null || $level === $before) {
            return;
        }

        $user->removePermission('wawancara.view', 'wawancara.edit');

        if ($level !== '') {
            $user->addPermission(...($level === 'edit' ? ['wawancara.view', 'wawancara.edit'] : ['wawancara.view']));
        }

        service('audit')->log('user_permissions_changed', 'users', (int) $user->id, ['wawancara' => $before], ['wawancara' => $level], 'Izin wawancara pengguna diubah');
    }

    /**
     * Super Admin accounts that are not deactivated.
     */
    private static function activeSuperAdmins(): int
    {
        $tables = config('Auth')->tables;

        return db_connect()->table($tables['groups_users'] . ' AS gu')
            ->join('users', 'users.id = gu.user_id')
            ->where('gu.group', 'superadmin')
            ->where('users.deleted_at IS NULL')
            ->groupStart()->where('users.status IS NULL')->orWhere('users.status !=', 'banned')->groupEnd()
            ->countAllResults();
    }

    public function deactivate(int $id): RedirectResponse
    {
        $target = $this->findManageable($id, false);

        if ($target instanceof RedirectResponse) {
            return $target;
        }

        if (in_array('superadmin', $target->getGroups() ?? [], true) && ! $target->isBanned() && self::activeSuperAdmins() <= 1) {
            return redirect()->route('pengguna.ubah', [$target->id])->with('error', lang('Pengguna.lastSuperAdmin'));
        }

        $target->ban(lang('Pengguna.bannedMessage'));
        service('audit')->log('user_deactivated', 'users', (int) $target->id, null, null, 'Akun dinonaktifkan');

        return redirect()->route('pengguna.ubah', [$target->id])->with('message', lang('Pengguna.deactivated', [$target->full_name ?: $target->username]));
    }

    public function activate(int $id): RedirectResponse
    {
        $target = $this->findManageable($id, false);

        if ($target instanceof RedirectResponse) {
            return $target;
        }

        $target->unBan();
        service('audit')->log('user_activated', 'users', (int) $target->id, null, null, 'Akun diaktifkan kembali');

        return redirect()->route('pengguna.ubah', [$target->id])->with('message', lang('Pengguna.activated', [$target->full_name ?: $target->username]));
    }

    public function resetPassword(int $id): RedirectResponse
    {
        $target = $this->findManageable($id, false);

        if ($target instanceof RedirectResponse) {
            return $target;
        }

        $password = self::temporaryPassword();
        $target->setPassword($password);
        $this->users->save($target);
        $target->forcePasswordReset();

        // Sign the user out everywhere: remove remember-me tokens.
        db_connect()->table(config('Auth')->tables['remember_tokens'])->where('user_id', $target->id)->delete();

        service('audit')->log('password_reset', 'users', (int) $target->id, null, null, 'Kata sandi dibuat ulang oleh admin');

        return redirect()->route('pengguna.ubah', [$target->id])
            ->with('message', lang('Pengguna.resetDone', [$target->full_name ?: $target->username]))
            ->with('temp_password', $password);
    }

    public function resetTwoFactor(int $id): RedirectResponse
    {
        $target = $this->findManageable($id, false);

        if ($target instanceof RedirectResponse) {
            return $target;
        }

        service('twoFactor')->disable((int) $target->id);

        return redirect()->route('pengguna.ubah', [$target->id])->with('message', lang('Pengguna.twoFactorReset', [$target->full_name ?: $target->username]));
    }

    /**
     * Readable one-time password, e.g. "Kp7w-Tq3x-Mz9d" (no 0/O, 1/l/I).
     */
    public static function temporaryPassword(): string
    {
        $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $groups   = [];

        for ($g = 0; $g < 3; $g++) {
            $part = '';

            for ($i = 0; $i < 4; $i++) {
                $part .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }

            $groups[] = $part;
        }

        return implode('-', $groups);
    }

    /**
     * Loads a user the current admin may manage, or a redirect explaining why not.
     */
    private function findManageable(int $id, bool $allowSelf = true): RedirectResponse|User
    {
        $target = $this->users->findById($id);

        if (! $target instanceof User) {
            throw PageNotFoundException::forPageNotFound(lang('Pengguna.notFound'));
        }

        if (! $allowSelf && (int) $target->id === (int) auth()->id()) {
            return redirect()->route('pengguna.ubah', [$id])->with('error', lang('Pengguna.cannotSelf'));
        }

        if (! $this->canManageAdmins() && array_intersect($target->getGroups() ?? [], self::PROTECTED_ROLES) !== [] && (int) $target->id !== (int) auth()->id()) {
            return redirect()->route('pengguna')->with('error', lang('Pengguna.protectedAccount'));
        }

        return $target;
    }

    private function canManageAdmins(): bool
    {
        return auth()->user()->can('pengguna.kelola-admin');
    }

    /**
     * @return array<string, array{key: string, title: string, description: string, locked: bool}>
     */
    private function roleOptions(): array
    {
        $options = [];

        foreach (config('AuthGroups')->groups as $key => $group) {
            $options[$key] = ['key' => $key, 'title' => $group['title'], 'description' => $group['description'], 'locked' => in_array($key, self::PROTECTED_ROLES, true) && ! $this->canManageAdmins()];
        }

        return $options;
    }

    /**
     * Roles from the form that the admin may assign. Locked roles the user
     * already has are kept as they are.
     *
     * @param list<string> $current
     *
     * @return list<string>|null Null when nothing valid was chosen.
     */
    private function postedRoles(array $current = []): ?array
    {
        $options = $this->roleOptions();
        $roles   = [];

        foreach ((array) $this->request->getPost('roles') as $role) {
            if (isset($options[$role]) && ! $options[$role]['locked']) {
                $roles[] = $role;
            }
        }

        foreach ($current as $role) {
            if (isset($options[$role]) && $options[$role]['locked']) {
                $roles[] = $role;
            }
        }

        $roles = array_values(array_unique($roles));

        return $roles === [] ? null : $roles;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function rules(?int $id): array
    {
        $identities = config('Auth')->tables['identities'];
        $ignoreUser = $id === null ? '' : ',id,' . $id;
        $ignoreIdn  = $id === null ? '' : ',user_id,' . $id;

        return [
            'full_name' => ['label' => lang('Pengguna.fullName'), 'rules' => 'required|max_length[100]'],
            'username'  => [
                'label'  => lang('Pengguna.username'),
                'rules'  => 'required|min_length[3]|max_length[30]|regex_match[/\A[a-zA-Z0-9.]+\z/]|is_unique[users.username' . $ignoreUser . ']',
                'errors' => ['is_unique' => 'Nama pengguna ini sudah dipakai. Pilih nama lain.', 'regex_match' => 'Nama pengguna hanya boleh berisi huruf, angka, atau titik.'],
            ],
            'email' => [
                'label'  => lang('Pengguna.email'),
                'rules'  => 'required|valid_email|max_length[254]|is_unique[' . $identities . '.secret' . $ignoreIdn . ']',
                'errors' => ['is_unique' => 'Email ini sudah dipakai akun lain.'],
            ],
        ];
    }
}
