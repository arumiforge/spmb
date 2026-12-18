<?php

declare(strict_types=1);

namespace App\Modules\Pengguna\Http\Controllers;

use App\Auth\Roles\SchoolRole;
use App\Models\User;
use App\Modules\Pengguna\Actions\UserAccounts;
use App\Modules\Pengguna\Http\Requests\SaveUserRequest;
use App\Modules\Pengguna\Policies\UserPolicy;
use App\Modules\Pengguna\Support\Copy;
use App\Modules\Pengguna\Support\InterviewAccess;
use App\Modules\Pengguna\Support\UserPresenter;
use App\Modules\Pengguna\Support\UserTable;
use App\Platform\Plans\PlanLimitKey;
use Illuminate\Auth\Access\Response as AccessResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Staff accounts of the school (`/pengguna`, D-021, D-145, D-208): list, add and change. Account actions
 * (deactivate, new password, two-step verification) are in AccountController.
 */
final class UserController
{
    public function __construct(private readonly UserAccounts $accounts) {}

    public function index(Request $request): Response
    {
        $actor = self::actor($request);
        Gate::authorize('viewAny', User::class);

        return Inertia::render('Pengguna/Index', [
            'users' => UserTable::result($request, $actor),
            'roleOptions' => array_map(
                static fn (SchoolRole $role): array => ['value' => $role->value, 'label' => $role->label()],
                SchoolRole::cases(),
            ),
            'canCreate' => $actor->can('create', User::class),
            'limitReached' => ! $this->accounts->canAddStaff(),
            'canManageSecurity' => $actor->can('sistem.keamanan'),
            'title' => Copy::get('title'),
            'description' => Copy::get('description'),
            'breadcrumbs' => [['label' => Copy::get('title')]],
        ]);
    }

    public function create(Request $request): Response
    {
        $actor = self::actor($request);
        Gate::authorize('create', User::class);

        return Inertia::render('Pengguna/Form', [
            'title' => Copy::get('add'),
            'description' => Copy::get('form.createDescription'),
            'account' => null,
            'roleOptions' => UserPresenter::roleOptions($actor),
            'canSetInterview' => $actor->can(UserPolicy::EDIT),
            'limitReached' => ! $this->accounts->canAddStaff(),
            'limitMessage' => PlanLimitKey::StaffAccounts->refusal(),
            'breadcrumbs' => [
                ['label' => Copy::get('title'), 'url' => route('pengguna.index', absolute: false)],
                ['label' => Copy::get('add')],
            ],
        ]);
    }

    public function store(SaveUserRequest $request): RedirectResponse
    {
        $actor = self::actor($request);
        Gate::authorize('create', User::class);

        if (! $this->accounts->canAddStaff()) {
            Inertia::flash('error', PlanLimitKey::StaffAccounts->refusal());

            return back();
        }

        $roles = $request->roles() ?? [];

        foreach ($roles as $role) {
            self::check(Gate::inspect('giveRole', [User::class, $role]), 'roles');
        }

        $interview = $actor->can(UserPolicy::EDIT) ? ($request->interview() ?? InterviewAccess::None) : InterviewAccess::None;

        [$user, $password] = $this->accounts->create($request->fields(), $roles, $interview);

        Inertia::flash('success', Copy::get('created', ['name' => $user->name]));
        Inertia::flash('temporaryPassword', ['name' => $user->name, 'password' => $password]);

        return to_route('pengguna.edit', $user);
    }

    public function edit(Request $request, User $pengguna): Response
    {
        $actor = self::actor($request);
        Gate::authorize('viewAny', User::class);

        return Inertia::render('Pengguna/Form', [
            'title' => Copy::get('editTitle'),
            'description' => Copy::get('form.editDescription'),
            'account' => UserPresenter::account($pengguna, $actor),
            'roleOptions' => UserPresenter::roleOptions($actor, UserPolicy::roles($pengguna)),
            'canSetInterview' => Gate::allows('setInterviewAccess', $pengguna),
            'limitReached' => false,
            'limitMessage' => null,
            'breadcrumbs' => [
                ['label' => Copy::get('title'), 'url' => route('pengguna.index', absolute: false)],
                ['label' => $pengguna->name],
            ],
        ]);
    }

    public function update(SaveUserRequest $request, User $pengguna): RedirectResponse
    {
        Gate::authorize('update', $pengguna);

        $roles = $request->roles();

        if ($roles !== null && $roles !== UserPolicy::roles($pengguna)) {
            self::check(Gate::inspect('setRoles', [$pengguna, $roles]), 'roles');
        } else {
            $roles = null;
        }

        $interview = $request->interview();

        if ($interview instanceof InterviewAccess && $interview !== InterviewAccess::of($pengguna)) {
            self::check(Gate::inspect('setInterviewAccess', $pengguna), 'interview');
        } else {
            $interview = null;
        }

        $this->accounts->update($pengguna, $request->fields(), $roles, $interview);

        Inertia::flash('success', Copy::get('updated', ['name' => $pengguna->name]));

        return to_route('pengguna.edit', $pengguna);
    }

    /**
     * Turns a denied policy answer into an error on the form field, so the person sees why.
     */
    private static function check(AccessResponse $response, string $field): void
    {
        if ($response->denied()) {
            throw ValidationException::withMessages([$field => $response->message() ?? Copy::get('policy.noPermission')]);
        }
    }

    private static function actor(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
