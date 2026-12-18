<?php

declare(strict_types=1);

namespace App\Central\Admins;

use App\Auth\Accounts;
use App\Central\Models\PlatformUser;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Page props of the "Admin platform" pages (types in resources/js/pages/Platform/AdminPlatform/types.ts). Never
 * sends secrets: no password hash, two-factor secret or recovery codes, no passkey data beyond a count.
 */
final class AdminPresenter
{
    public const array SORTABLE = ['name', 'lastLoginAt'];

    public const string DEFAULT_SORT = 'name';

    public const array PER_PAGE = [25, 50, 100];

    /**
     * The list in the `{data, meta}` shape of the DataTable kit: search by name or email, filter by status.
     *
     * @return array{data: list<array<string, mixed>>, meta: array<string, mixed>}
     */
    public static function table(Request $request, PlatformUser $actor): array
    {
        $q = trim($request->string('q')->toString());
        $status = $request->string('filter.status')->toString();
        $filters = in_array($status, ['aktif', 'nonaktif'], true) ? ['status' => $status] : [];
        $sort = $request->string('sort')->toString();
        $sort = in_array(ltrim($sort, '-'), self::SORTABLE, true) ? $sort : self::DEFAULT_SORT;
        $perPage = in_array($request->integer('per_page'), self::PER_PAGE, true) ? $request->integer('per_page') : self::PER_PAGE[0];

        $query = PlatformUser::query()->withCount('passkeys');

        if ($q !== '') {
            $like = '%'.addcslashes(mb_strtolower($q), '%_\\').'%';
            $query->where(static function (Builder $where) use ($like): void {
                $where->whereRaw('lower(name) like ?', [$like])->orWhereRaw('lower(email) like ?', [$like]);
            });
        }

        if (isset($filters['status'])) {
            $filters['status'] === 'aktif' ? $query->whereNull('deactivated_at') : $query->whereNotNull('deactivated_at');
        }

        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-') === 'lastLoginAt' ? 'last_login_at' : 'name';
        $query->orderBy($column, $direction)->orderBy('id');

        $page = $query->paginate($perPage)->withQueryString();

        return [
            'data' => array_values(array_map(
                static fn (PlatformUser $admin): array => self::row($admin, $actor),
                $page->items(),
            )),
            'meta' => [
                'page' => $page->currentPage(),
                'perPage' => $page->perPage(),
                'total' => $page->total(),
                'lastPage' => $page->lastPage(),
                'sort' => $sort,
                'q' => $q,
                'filters' => (object) $filters,
                'sortable' => self::SORTABLE,
                'defaultSort' => self::DEFAULT_SORT,
                'perPageOptions' => self::PER_PAGE,
                'defaultPerPage' => self::PER_PAGE[0],
            ],
        ];
    }

    /**
     * A row of the list.
     *
     * @return array<string, mixed>
     */
    public static function row(PlatformUser $admin, PlatformUser $actor): array
    {
        $passkeys = $admin->getAttribute('passkeys_count');

        return [
            'id' => $admin->id,
            'name' => $admin->name,
            'email' => $admin->email,
            'active' => $admin->isActive(),
            'twoFactor' => Accounts::hasTwoFactor($admin),
            'passkeys' => is_int($passkeys) ? $passkeys : $admin->passkeys()->count(),
            'lastLoginAt' => $admin->last_login_at?->toIso8601String(),
            'isSelf' => $actor->is($admin),
        ];
    }

    /**
     * The account on the edit page, with what the person looking may do to it.
     *
     * @return array<string, mixed>
     */
    public static function account(PlatformUser $admin, PlatformUser $actor): array
    {
        $gate = Gate::forUser($actor);

        return [
            ...self::row($admin, $actor),
            // A started but unconfirmed setup counts too: it can be switched off as well.
            'twoFactor' => $admin->two_factor_secret !== null,
            'abilities' => [
                'deactivate' => self::ability($gate->inspect('deactivate', $admin)),
                'activate' => self::ability($gate->inspect('activate', $admin)),
                'resetPassword' => self::ability($gate->inspect('resetPassword', $admin)),
                'disableTwoFactor' => self::ability($gate->inspect('disableTwoFactor', $admin)),
            ],
        ];
    }

    /**
     * @return array{allowed: bool, reason: string|null}
     */
    private static function ability(Response $response): array
    {
        return ['allowed' => $response->allowed(), 'reason' => $response->allowed() ? null : $response->message()];
    }
}
