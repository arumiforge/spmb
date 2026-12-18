<?php

declare(strict_types=1);

namespace App\Modules\Pengguna\Support;

use App\Auth\Roles\SchoolRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * The staff list in the shape of the DataTable kit (`TableResult` in resources/js/lib/table-query.ts): `q` searches
 * name, username and email; `filter[peran]` and `filter[status]` (`aktif`, `nonaktif`); `sort` by name or last
 * sign-in. Hidden support users (D-209) are never listed.
 */
final class UserTable
{
    public const array SORTABLE = ['name', 'lastLoginAt'];

    public const string DEFAULT_SORT = 'name';

    public const array PER_PAGE = [25, 50, 100];

    /**
     * @return array{data: list<array<string, mixed>>, meta: array<string, mixed>}
     */
    public static function result(Request $request, User $actor): array
    {
        $q = trim($request->string('q')->toString());
        $filters = self::filters($request);
        $sort = $request->string('sort')->toString();
        $sort = in_array(ltrim($sort, '-'), self::SORTABLE, true) ? $sort : self::DEFAULT_SORT;
        $perPage = in_array($request->integer('per_page'), self::PER_PAGE, true) ? $request->integer('per_page') : self::PER_PAGE[0];

        $query = User::query()->staff()->with(['roles', 'permissions']);

        if ($q !== '') {
            $like = '%'.addcslashes(mb_strtolower($q), '%_\\').'%';
            $query->where(static function (Builder $where) use ($like): void {
                $where->whereRaw('lower(name) like ?', [$like])
                    ->orWhereRaw('lower(username) like ?', [$like])
                    ->orWhereRaw('lower(email) like ?', [$like]);
            });
        }

        if (isset($filters['peran'])) {
            $query->role($filters['peran']);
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
                static fn (User $user): array => UserPresenter::row($user, $actor),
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
     * @return array{peran?: string, status?: string}
     */
    private static function filters(Request $request): array
    {
        $filters = [];
        $role = $request->string('filter.peran')->toString();
        $status = $request->string('filter.status')->toString();

        if (SchoolRole::tryFrom($role) instanceof SchoolRole) {
            $filters['peran'] = $role;
        }

        if (in_array($status, ['aktif', 'nonaktif'], true)) {
            $filters['status'] = $status;
        }

        return $filters;
    }
}
