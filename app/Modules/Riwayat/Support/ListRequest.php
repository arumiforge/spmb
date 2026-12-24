<?php

declare(strict_types=1);

namespace App\Modules\Riwayat\Support;

use App\Models\User;
use App\Platform\Settings\Contracts\SchoolSettings;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Throwable;

/**
 * The query string of both lists in the DataTable kit's shape (`q`, `per_page`, `filter[…]`) and the `meta` that goes
 * back. Unknown values are dropped, so a filter never fails.
 */
final readonly class ListRequest
{
    public const string SYSTEM = 'sistem';

    public const string APPLICANT = 'pendaftar';

    public const string SUPPORT = 'dukungan';

    private const array PER_PAGE = [25, 50, 100];

    public function __construct(private Request $request, private SchoolSettings $settings, private string $zone) {}

    public function search(): string
    {
        return mb_substr(trim($this->request->string('q')->toString()), 0, 100);
    }

    public function filter(string $key): string
    {
        $filters = $this->request->query('filter');
        $value = is_array($filters) ? ($filters[$key] ?? null) : null;

        return is_string($value) ? trim($value) : '';
    }

    public static function id(string $value): ?int
    {
        return preg_match('/^[1-9]\d{0,9}$/', $value) === 1 ? (int) $value : null;
    }

    /**
     * Limits `$column` to the days `filter[dari]` up to and including `filter[sampai]` of the school's time zone.
     */
    public function betweenDates(Builder $query, string $column): void
    {
        $from = $this->day('dari');
        $until = $this->day('sampai');

        if ($from instanceof CarbonImmutable) {
            $query->where($column, '>=', $from->utc());
        }

        if ($until instanceof CarbonImmutable) {
            $query->where($column, '<', $until->addDay()->utc());
        }
    }

    public function perPage(): int
    {
        $chosen = $this->request->integer('per_page');

        return in_array($chosen, $this->pageOptions(), true) ? $chosen : $this->defaultPerPage();
    }

    /**
     * @param  LengthAwarePaginator<int, *>  $page
     * @param  array<string, string>  $filters  the accepted filters besides the dates
     * @return array<string, mixed>
     */
    public function meta(LengthAwarePaginator $page, array $filters): array
    {
        $dates = ['dari' => $this->day('dari')?->format('Y-m-d') ?? '', 'sampai' => $this->day('sampai')?->format('Y-m-d') ?? ''];

        return [
            'page' => $page->currentPage(),
            'perPage' => $page->perPage(),
            'total' => $page->total(),
            'lastPage' => $page->lastPage(),
            'sort' => null,
            'q' => $this->search(),
            'filters' => (object) array_filter([...$filters, ...$dates], static fn (string $value): bool => $value !== ''),
            'sortable' => [],
            'defaultSort' => null,
            'perPageOptions' => $this->pageOptions(),
            'defaultPerPage' => $this->defaultPerPage(),
        ];
    }

    /**
     * The staff accounts of the school (support accounts left out), for the staff filter.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function staff(): array
    {
        return array_values(User::query()->whereNull('support_platform_user_id')->orderBy('name')->get(['id', 'name'])
            ->map(static fn (User $user): array => ['value' => (string) $user->id, 'label' => $user->name])->all());
    }

    private function day(string $key): ?CarbonImmutable
    {
        $value = $this->filter($key);

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        try {
            $day = CarbonImmutable::createFromFormat('!Y-m-d', $value, $this->zone);
        } catch (Throwable) {
            return null;
        }

        return $day instanceof CarbonImmutable && $day->format('Y-m-d') === $value ? $day : null;
    }

    private function defaultPerPage(): int
    {
        $value = $this->settings->get('staff.list_page_size', 25);

        return is_int($value) && $value >= 10 && $value <= 100 ? $value : 25;
    }

    /**
     * @return list<int>
     */
    private function pageOptions(): array
    {
        $options = array_values(array_unique([$this->defaultPerPage(), ...self::PER_PAGE]));
        sort($options);

        return $options;
    }
}
