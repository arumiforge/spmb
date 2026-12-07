<?php

declare(strict_types=1);

namespace App\Libraries\DataTable;

use Closure;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\Model;

/**
 * Server side of the React DataTable (resources/js/components/spmb/DataTable.tsx).
 *
 * Reads `page`, `per_page`, `sort` (`column` or `-column` for descending), `q` and `filter[<key>]` from the
 * query string and applies them to a query builder or model. Only whitelisted keys reach SQL: sort keys map
 * to configured columns, search runs over configured columns with escaped LIKE values, and filter values must
 * be one of the configured values. Anything else falls back to the defaults.
 *
 *   $table = TableParams::make()
 *       ->sortable(['nama' => 'users.full_name', 'dibuat' => 'users.created_at'], default: '-dibuat')
 *       ->searchable(['users.full_name', 'users.username'])
 *       ->filter('status', 'users.active', ['aktif' => 1, 'nonaktif' => 0])
 *       ->fromRequest($this->request);
 *
 *   return Inertia::render('Pengguna/Index', [
 *       'pengguna' => fn () => $table->paginate(model(UserModel::class), fn ($user) => [...]),
 *   ]);
 */
final class TableParams
{
    public const PER_PAGE_OPTIONS  = [10, 25, 50, 100];
    public const DEFAULT_PER_PAGE  = 25;
    public const MAX_SEARCH_LENGTH = 100;
    public const MAX_SEARCH_WORDS  = 5;
    public const MAX_PAGE          = 1_000_000;

    /**
     * @var array<string, string> sort key => SQL column
     */
    private array $sortable = [];

    private ?string $defaultSort = null;

    /**
     * @var list<string>
     */
    private array $searchable = [];

    /**
     * @var array<string, array{column: Closure|string, values: array<string, mixed>}>
     */
    private array $filters = [];

    /**
     * @var list<int>
     */
    private array $perPageOptions = self::PER_PAGE_OPTIONS;

    private int $defaultPerPage = self::DEFAULT_PER_PAGE;
    private ?string $tiebreaker = null;
    private int $page           = 1;
    private int $perPage        = self::DEFAULT_PER_PAGE;
    private ?string $sort       = null;
    private string $q           = '';

    /**
     * @var array<string, string> filter key => chosen value (as in the query string)
     */
    private array $activeFilters = [];

    public static function make(): self
    {
        return new self();
    }

    /**
     * @param array<string, string> $columns sort key (as sent by the browser) => SQL column
     * @param string|null           $default e.g. "-dibuat" (newest first)
     */
    public function sortable(array $columns, ?string $default = null): self
    {
        $this->sortable    = $columns;
        $this->defaultSort = $default !== null && isset($columns[ltrim($default, '-')]) ? $default : null;
        $this->sort        = $this->defaultSort;

        return $this;
    }

    /**
     * @param list<string> $columns SQL columns searched with LIKE
     */
    public function searchable(array $columns): self
    {
        $this->searchable = array_values($columns);

        return $this;
    }

    /**
     * A select filter. `$values` is a list of allowed values (sent and stored the same) or a map of
     * query-string value => SQL value. `$column` is an SQL column, or a closure
     * `fn (BaseBuilder|Model $query, mixed $value): void` for anything more complex.
     *
     * @param array<array-key, mixed> $values
     */
    public function filter(string $key, Closure|string $column, array $values): self
    {
        $map = array_is_list($values)
            ? array_combine(array_map('strval', $values), $values)
            : array_combine(array_map('strval', array_keys($values)), array_values($values));

        $this->filters[$key] = ['column' => $column, 'values' => $map];

        return $this;
    }

    /**
     * @param list<int> $options
     */
    public function perPage(array $options, ?int $default = null): self
    {
        $options = array_values(array_unique(array_filter(array_map('intval', $options), static fn (int $n): bool => $n > 0)));
        sort($options);
        $this->perPageOptions = $options === [] ? self::PER_PAGE_OPTIONS : $options;
        $this->defaultPerPage = $default !== null && in_array($default, $this->perPageOptions, true)
            ? $default
            : ($this->perPageOptions[0] ?? self::DEFAULT_PER_PAGE);
        $this->perPage = $this->defaultPerPage;

        return $this;
    }

    /**
     * A unique column added after the chosen sort so pages never repeat or skip rows (e.g. "users.id").
     */
    public function tiebreaker(string $column): self
    {
        $this->tiebreaker = $column;

        return $this;
    }

    public function fromRequest(RequestInterface $request): self
    {
        $query = $request instanceof IncomingRequest ? $request->getGet() : [];

        return $this->fromQuery(is_array($query) ? $query : []);
    }

    /**
     * @param array<string, mixed> $query
     */
    public function fromQuery(array $query): self
    {
        $page       = filter_var($query['page'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => self::MAX_PAGE]]);
        $this->page = $page === false ? 1 : $page;

        $perPage       = filter_var($query['per_page'] ?? null, FILTER_VALIDATE_INT);
        $this->perPage = $perPage !== false && in_array($perPage, $this->perPageOptions, true) ? $perPage : $this->defaultPerPage;

        $sort       = $query['sort'] ?? null;
        $this->sort = is_string($sort) && ! str_starts_with($sort, '--') && isset($this->sortable[ltrim($sort, '-')])
            ? $sort
            : $this->defaultSort;

        $q       = $query['q'] ?? '';
        $q       = is_string($q) ? trim((string) preg_replace('/\s+/u', ' ', $q)) : '';
        $this->q = $this->searchable === [] ? '' : mb_substr($q, 0, self::MAX_SEARCH_LENGTH);

        $this->activeFilters = [];
        $filters             = $query['filter'] ?? [];

        if (is_array($filters)) {
            foreach ($this->filters as $key => $filter) {
                $value = $filters[$key] ?? null;

                if (is_string($value) && array_key_exists($value, $filter['values'])) {
                    $this->activeFilters[$key] = $value;
                }
            }
        }

        return $this;
    }

    public function page(): int
    {
        return $this->page;
    }

    public function perPageValue(): int
    {
        return $this->perPage;
    }

    public function sort(): ?string
    {
        return $this->sort;
    }

    public function search(): string
    {
        return $this->q;
    }

    /**
     * @return array<string, string>
     */
    public function filters(): array
    {
        return $this->activeFilters;
    }

    /**
     * Applies the filters and the search (WHERE only; no ORDER BY or LIMIT).
     *
     * @template T of BaseBuilder|Model
     *
     * @param T $query
     *
     * @return T
     */
    public function applyWhere(BaseBuilder|Model $query): BaseBuilder|Model
    {
        foreach ($this->activeFilters as $key => $value) {
            $filter = $this->filters[$key];
            $sql    = $filter['values'][$value];

            if ($filter['column'] instanceof Closure) {
                ($filter['column'])($query, $sql);
            } elseif ($sql === null) {
                $query->where($filter['column'] . ' IS NULL', null, false);
            } else {
                $query->where($filter['column'], $sql);
            }
        }

        if ($this->q !== '') {
            $words  = array_slice(array_unique(explode(' ', $this->q)), 0, self::MAX_SEARCH_WORDS);
            $db     = $query instanceof Model ? $query->builder()->db() : $query->db();
            $escape = $db->likeEscapeChar;

            // Every word must appear in one of the columns. The value is bound and quoted by like(); % and _
            // typed by the user are escaped here so they match literally (CI4 adds the ESCAPE clause).
            foreach ($words as $word) {
                $literal = str_replace([$escape, '%', '_'], [$escape . $escape, $escape . '%', $escape . '_'], $word);
                $query->groupStart();

                foreach ($this->searchable as $column) {
                    $query->orLike($column, $literal);
                }
                $query->groupEnd();
            }
        }

        return $query;
    }

    /**
     * Applies the sort (ORDER BY).
     *
     * @template T of BaseBuilder|Model
     *
     * @param T $query
     *
     * @return T
     */
    public function applySort(BaseBuilder|Model $query): BaseBuilder|Model
    {
        $direction = 'ASC';

        if ($this->sort !== null) {
            $direction = str_starts_with($this->sort, '-') ? 'DESC' : 'ASC';
            $query->orderBy($this->sortable[ltrim($this->sort, '-')], $direction);
        }

        if ($this->tiebreaker !== null) {
            $query->orderBy($this->tiebreaker, $direction);
        }

        return $query;
    }

    /**
     * Runs the query for the current page: `{data: [...], meta: {...}}` for an Inertia prop.
     * A page beyond the last one shows the last page.
     *
     * @param (callable(mixed): mixed)|null $map turns each row (array, object or entity) into what the page needs
     *
     * @return array{data: list<mixed>, meta: array<string, mixed>}
     */
    public function paginate(BaseBuilder|Model $query, ?callable $map = null): array
    {
        $this->applyWhere($query);

        $total      = (int) $query->countAllResults(false);
        $lastPage   = max(1, (int) ceil($total / $this->perPage));
        $this->page = min($this->page, $lastPage);
        $offset     = ($this->page - 1) * $this->perPage;

        $this->applySort($query);

        $rows = $query instanceof Model
            ? $query->findAll($this->perPage, $offset)
            : $query->limit($this->perPage, $offset)->get()->getResultArray();

        $data = array_values($map === null ? $rows : array_map($map, $rows));

        return ['data' => $data, 'meta' => $this->meta($total)];
    }

    /**
     * @return array<string, mixed>
     */
    public function meta(int $total): array
    {
        $lastPage = max(1, (int) ceil($total / $this->perPage));

        return [
            'page'           => min($this->page, $lastPage),
            'perPage'        => $this->perPage,
            'total'          => $total,
            'lastPage'       => $lastPage,
            'sort'           => $this->sort,
            'q'              => $this->q,
            'filters'        => (object) $this->activeFilters,
            'sortable'       => array_keys($this->sortable),
            'defaultSort'    => $this->defaultSort,
            'perPageOptions' => $this->perPageOptions,
            'defaultPerPage' => $this->defaultPerPage,
        ];
    }
}
