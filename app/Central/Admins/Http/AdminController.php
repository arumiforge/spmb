<?php

declare(strict_types=1);

namespace App\Central\Admins\Http;

use App\Central\Admins\AdminPresenter;
use App\Central\Admins\Copy;
use App\Central\Admins\PlatformAdmins;
use App\Central\Models\PlatformUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Platform Admin accounts (`/admin-platform` on the central hosts, D-206, D-207): list, add and change name and
 * email. Account actions (deactivate, new password, two-step verification) are in AdminAccountController.
 *
 * Redirects use paths, not absolute route URLs: the routes are named on the first central host only.
 */
final readonly class AdminController
{
    public const string INDEX = '/admin-platform';

    public function __construct(private PlatformAdmins $admins) {}

    public function index(Request $request): Response
    {
        $actor = self::actor($request);
        Gate::authorize('viewAny', PlatformUser::class);

        return Inertia::render('Platform/AdminPlatform/Index', [
            'admins' => AdminPresenter::table($request, $actor),
            'title' => Copy::get('title'),
            'description' => Copy::get('description'),
            'breadcrumbs' => [['label' => Copy::get('title')]],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', PlatformUser::class);

        return Inertia::render('Platform/AdminPlatform/Form', [
            'title' => Copy::get('add'),
            'description' => Copy::get('form.createDescription'),
            'account' => null,
            'breadcrumbs' => [
                ['label' => Copy::get('title'), 'url' => self::INDEX],
                ['label' => Copy::get('add')],
            ],
        ]);
    }

    public function store(SaveAdminRequest $request): RedirectResponse
    {
        Gate::authorize('create', PlatformUser::class);

        [$admin, $password] = $this->admins->create($request->fields());

        Inertia::flash('success', Copy::get('created', ['name' => $admin->name]));
        Inertia::flash('temporaryPassword', ['name' => $admin->name, 'password' => $password]);

        return redirect(self::editPath($admin));
    }

    public function edit(Request $request, PlatformUser $admin): Response
    {
        $actor = self::actor($request);
        Gate::authorize('update', $admin);

        return Inertia::render('Platform/AdminPlatform/Form', [
            'title' => Copy::get('editTitle'),
            'description' => Copy::get('form.editDescription'),
            'account' => AdminPresenter::account($admin, $actor),
            'breadcrumbs' => [
                ['label' => Copy::get('title'), 'url' => self::INDEX],
                ['label' => $admin->name],
            ],
        ]);
    }

    public function update(SaveAdminRequest $request, PlatformUser $admin): RedirectResponse
    {
        Gate::authorize('update', $admin);

        $this->admins->update($admin, $request->fields());
        Inertia::flash('success', Copy::get('updated', ['name' => $admin->name]));

        return redirect(self::editPath($admin));
    }

    public static function editPath(PlatformUser $admin): string
    {
        return self::INDEX.'/'.$admin->id.'/ubah';
    }

    public static function actor(Request $request): PlatformUser
    {
        $user = $request->user();
        abort_unless($user instanceof PlatformUser, 403);

        return $user;
    }
}
