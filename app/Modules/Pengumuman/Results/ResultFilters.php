<?php

declare(strict_types=1);

namespace App\Modules\Pengumuman\Results;

use App\Modules\Pengumuman\Enums\PublicationStatus;
use Illuminate\Http\Request;

/**
 * Search, filters and order of Hasil Seleksi, read from the query string of the list and of the bulk actions
 * (`q`, `sort`, `filter[…]`). Unknown values are ignored.
 */
final readonly class ResultFilters
{
    /** `filter[hasil]` and `filter[status]` of applicants without a result, and `filter[pengumuman]` without one. */
    public const string NO_RESULT = 'belum';

    public const string NOT_ATTACHED = 'tanpa';

    public const string DEFAULT_SORT = 'nomor';

    public const array SORTABLE = ['nomor', 'nama', 'nilai', 'jumlah'];

    private const array IDS = ['gelombang', 'kelas', 'sesi'];

    /**
     * @param  array<string, string>  $chosen  filter values by key
     */
    private function __construct(public array $chosen, public string $search, public string $sort) {}

    /**
     * @param  bool  $scores  whether the school has the test module (its filters and sorts)
     */
    public static function from(Request $request, bool $scores): self
    {
        $input = $request->query('filter');
        $chosen = [];

        foreach (is_array($input) ? $input : [] as $key => $value) {
            if (is_string($key) && is_string($value) && self::fits($key, $value, $scores)) {
                $chosen[$key] = $value;
            }
        }

        $search = $request->query('q');
        $sort = $request->query('sort');
        $sortable = $scores ? self::SORTABLE : ['nomor', 'nama'];

        return new self(
            $chosen,
            is_string($search) ? mb_substr(trim($search), 0, 100) : '',
            is_string($sort) && preg_match('/\A-?[a-z]+\z/', $sort) === 1 && in_array(ltrim($sort, '-'), $sortable, true) ? $sort : self::DEFAULT_SORT,
        );
    }

    public function id(string $key): ?int
    {
        return isset($this->chosen[$key]) && ctype_digit($this->chosen[$key]) ? (int) $this->chosen[$key] : null;
    }

    private static function fits(string $key, string $value, bool $scores): bool
    {
        $isId = preg_match('/\A[1-9]\d{0,14}\z/', $value) === 1;

        return match (true) {
            $key === 'sesi' && ! $scores => false,
            in_array($key, self::IDS, true) => $isId,
            $key === 'pengumuman' => $isId || $value === self::NOT_ATTACHED,
            $key === 'hasil' => preg_match('/\A[a-z0-9_]{1,30}\z/', $value) === 1,
            $key === 'status' => $value === self::NO_RESULT || PublicationStatus::tryFrom($value) instanceof PublicationStatus,
            default => false,
        };
    }
}
