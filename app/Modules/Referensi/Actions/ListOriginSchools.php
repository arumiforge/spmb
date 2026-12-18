<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Actions;

use App\Modules\Referensi\Data\OriginSchoolData;
use App\Modules\Referensi\Enums\SchoolLevel;
use App\Modules\Referensi\Models\OriginSchoolLocal;
use App\Modules\Referensi\Support\SearchName;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * One page of the school's own list in the shape the DataTable kit reads (`{data, meta}`, see
 * resources/js/lib/table-query.ts): `q` (every word in the name, or the start of the NPSN), `filter[status]`
 * (`aktif`/`nonaktif`), `filter[jenjang]` (a SchoolLevel), `sort` (`nama`, `npsn`, `-` for descending), `per_page`,
 * `page`. Unknown values fall back to the defaults.
 */
final class ListOriginSchools
{
    public const array PER_PAGE = [10, 25, 50];

    public const int DEFAULT_PER_PAGE = 25;

    public const string DEFAULT_SORT = 'nama';

    /** @var array<string, string> sort key => column */
    private const array SORTABLE = ['nama' => 'search_name', 'npsn' => 'npsn'];

    private const array STATUS = ['aktif' => true, 'nonaktif' => false];

    /**
     * @return array{data: list<OriginSchoolData>, meta: array<string, mixed>}
     */
    public function handle(Request $request): array
    {
        $q = trim($request->string('q')->toString());
        $filters = $this->filters($request);
        $sort = $request->string('sort')->toString();
        $sort = array_key_exists(ltrim($sort, '-'), self::SORTABLE) ? $sort : self::DEFAULT_SORT;
        $perPage = $request->integer('per_page', self::DEFAULT_PER_PAGE);
        $perPage = in_array($perPage, self::PER_PAGE, true) ? $perPage : self::DEFAULT_PER_PAGE;

        $query = OriginSchoolLocal::query();
        $this->search($query, $q);

        if (isset($filters['status'])) {
            $query->where('is_active', self::STATUS[$filters['status']]);
        }

        if (isset($filters['jenjang'])) {
            $query->where('level', $filters['jenjang']);
        }

        $column = self::SORTABLE[ltrim($sort, '-')];
        $query->orderBy($column, str_starts_with($sort, '-') ? 'desc' : 'asc')->orderBy('id');

        $total = $query->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $request->integer('page', 1)), $lastPage);
        $rows = $query->forPage($page, $perPage)->get();

        return [
            'data' => array_values($rows->map(OriginSchoolData::fromModel(...))->all()),
            'meta' => [
                'page' => $page,
                'perPage' => $perPage,
                'total' => $total,
                'lastPage' => $lastPage,
                'sort' => $sort,
                'q' => $q,
                'filters' => (object) $filters,
                'sortable' => array_keys(self::SORTABLE),
                'defaultSort' => self::DEFAULT_SORT,
                'perPageOptions' => self::PER_PAGE,
                'defaultPerPage' => self::DEFAULT_PER_PAGE,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function filters(Request $request): array
    {
        $given = $request->input('filter');
        $given = is_array($given) ? $given : [];
        $filters = [];

        if (is_string($given['status'] ?? null) && array_key_exists($given['status'], self::STATUS)) {
            $filters['status'] = $given['status'];
        }

        if (is_string($given['jenjang'] ?? null) && SchoolLevel::tryFrom($given['jenjang']) instanceof SchoolLevel) {
            $filters['jenjang'] = $given['jenjang'];
        }

        return $filters;
    }

    /**
     * Every word must be in the searchable name; a query of digits also finds NPSNs that start with it.
     *
     * @param  Builder<OriginSchoolLocal>  $query
     */
    private function search(Builder $query, string $q): void
    {
        $words = array_filter(explode(' ', SearchName::of($q)), static fn (string $word): bool => $word !== '');

        if ($words === []) {
            return;
        }

        $query->where(static function (Builder $where) use ($words, $q): void {
            $where->where(static function (Builder $name) use ($words): void {
                foreach ($words as $word) {
                    $name->where('search_name', 'like', '%'.$word.'%');
                }
            });

            $digits = preg_replace('/\s+/', '', $q) ?? '';

            if (preg_match('/^\d+$/', $digits) === 1) {
                $where->orWhere('npsn', 'like', $digits.'%');
            }
        });
    }
}
