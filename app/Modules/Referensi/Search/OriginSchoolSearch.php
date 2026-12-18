<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Search;

use App\Modules\Referensi\Enums\SchoolLevel;
use App\Modules\Referensi\Enums\SchoolStatus;
use App\Modules\Referensi\Models\OriginSchoolLocal;
use App\Modules\Referensi\Models\ReferenceSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Origin school search for the registration form (D-057, D-212): the school's own active list (tenant) and the
 * active national list (reference, read-only), by trigram match on `search_name`, or by NPSN when the text is
 * eight digits. Ranking: exact name or NPSN, the school's own list, the school's regency, its province, then
 * closeness. Reads only; stateless (Octane).
 *
 * @phpstan-type OriginSchoolResult array{key: string, source: 'reference'|'local', npsn: string|null, name: string, level: string, status: string|null, village: string|null, district: string|null, regency: string|null, province: string|null}
 */
final readonly class OriginSchoolSearch
{
    public const int LIMIT = 20;

    /** Shortest searchable text (after SearchName). */
    public const int MIN_LENGTH = 3;

    private const array COLUMNS = [
        'id', 'npsn', 'name', 'search_name', 'level', 'status', 'province_code', 'regency_code',
        'province_name', 'regency_name', 'district_name', 'village_name',
    ];

    /**
     * @return list<OriginSchoolResult>
     */
    public function search(?string $query, ?SchoolLevel $level, HomeRegion $home): array
    {
        $text = Trigram::text($query);

        if (strlen($text) < self::MIN_LENGTH) {
            return [];
        }

        $npsn = preg_match('/^\d{8}$/', $text) === 1 ? $text : null;

        $local = Trigram::within('tenant', fn (): array => $this->candidates(OriginSchoolLocal::query(), $text, $npsn, $level, $home));
        $reference = Trigram::within('reference', fn (): array => $this->candidates(ReferenceSchool::query(), $text, $npsn, $level, $home));

        $ranked = [];

        foreach ([['local', $local], ['reference', $reference]] as [$source, $rows]) {
            foreach ($rows as $row) {
                $ranked[] = [
                    'sort' => [
                        $this->isExact($row, $text, $npsn) ? 0 : 1,
                        $source === 'local' ? 0 : 1,
                        $home->rankOf($this->string($row, 'province_code'), $this->string($row, 'regency_code')),
                        -Trigram::score($row, 'score'),
                        -Trigram::score($row, 'closeness'),
                        $this->string($row, 'search_name'),
                    ],
                    'result' => $this->result($row, $source),
                ];
            }
        }

        usort($ranked, static fn (array $a, array $b): int => $a['sort'] <=> $b['sort']);

        return array_slice(array_column($ranked, 'result'), 0, self::LIMIT);
    }

    /**
     * The best LIMIT active matches of one list, ranked the same way within the list.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return list<TModel>
     */
    private function candidates(Builder $query, string $text, ?string $npsn, ?SchoolLevel $level, HomeRegion $home): array
    {
        [$match, $bindings] = Trigram::match($text);

        $query->select(self::COLUMNS)
            ->selectRaw('word_similarity(?, search_name) AS score', [$text])
            ->selectRaw('similarity(?, search_name) AS closeness', [$text])
            ->where('is_active', true)
            ->where(static function (Builder $where) use ($match, $bindings, $npsn): void {
                $where->whereRaw($match, $bindings);

                if ($npsn !== null) {
                    $where->orWhere('npsn', $npsn);
                }
            })
            ->when($level instanceof SchoolLevel, static fn (Builder $where): Builder => $where->where('level', $level?->value))
            ->orderByRaw('CASE WHEN search_name = ? OR npsn = ? THEN 0 ELSE 1 END', [$text, $npsn ?? ''])
            ->orderByRaw('CASE WHEN regency_code = ? THEN 0 WHEN province_code = ? THEN 1 ELSE 2 END', [$home->regencyCode ?? '', $home->provinceCode ?? ''])
            ->orderByDesc('score')
            ->orderByDesc('closeness')
            ->orderBy('search_name')
            ->limit(self::LIMIT);

        return array_values($query->get()->all());
    }

    private function isExact(Model $row, string $text, ?string $npsn): bool
    {
        return $this->string($row, 'search_name') === $text || ($npsn !== null && $this->string($row, 'npsn') === $npsn);
    }

    /**
     * @param  'local'|'reference'  $source
     * @return OriginSchoolResult
     */
    private function result(Model $row, string $source): array
    {
        $level = $row->getAttribute('level');
        $status = $row->getAttribute('status');

        return [
            'key' => ($source === 'local' ? 'lokal:' : 'ref:').$this->string($row, 'id'),
            'source' => $source,
            'npsn' => $this->string($row, 'npsn'),
            'name' => (string) $this->string($row, 'name'),
            'level' => $level instanceof SchoolLevel ? $level->value : (string) $this->string($row, 'level'),
            'status' => $status instanceof SchoolStatus ? $status->value : null,
            'village' => $this->string($row, 'village_name'),
            'district' => $this->string($row, 'district_name'),
            'regency' => $this->string($row, 'regency_name'),
            'province' => $this->string($row, 'province_name'),
        ];
    }

    private function string(Model $row, string $key): ?string
    {
        $value = $row->getAttribute($key);

        return is_scalar($value) ? (string) $value : null;
    }
}
