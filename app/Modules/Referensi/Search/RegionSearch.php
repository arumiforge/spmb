<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Search;

use App\Modules\Referensi\Enums\RegionLevel;
use App\Modules\Referensi\Models\Region;
use Illuminate\Database\Eloquent\Builder;

/**
 * Region search for the address on the registration form (D-111, D-212): trigram match on `search_name`, optionally
 * of one level, each result with its parents ("Berta, Susukan, Kabupaten Banjarnegara, Jawa Tengah"). Words that
 * name a kind of region ("desa", "kec.", "kab.") are dropped from the query. Ranking: exact name, the school's
 * regency, its province, closeness, then the higher level. Reads only; stateless (Octane).
 *
 * @phpstan-type RegionParent array{code: string, name: string, level: int}
 * @phpstan-type RegionResult array{code: string, name: string, level: int, path: string, parents: list<RegionParent>}
 */
final readonly class RegionSearch
{
    public const int LIMIT = 20;

    /** Shortest searchable text (after SearchName and dropping the region words). */
    public const int MIN_LENGTH = 3;

    /** Words that name a kind of region and are not part of region names. */
    private const array REGION_WORDS = ['desa', 'ds', 'kel', 'kelurahan', 'kec', 'kecamatan', 'kab', 'prov', 'provinsi'];

    /**
     * @return list<RegionResult>
     */
    public function search(?string $query, ?RegionLevel $level, HomeRegion $home): array
    {
        $words = array_diff(explode(' ', Trigram::text($query)), self::REGION_WORDS);
        $text = implode(' ', $words);

        if (strlen($text) < self::MIN_LENGTH) {
            return [];
        }

        $regions = Trigram::within('reference', fn (): array => $this->candidates($text, $level, $home));

        $ranked = array_map(static fn (Region $region): array => [
            'sort' => [
                $region->search_name === $text ? 0 : 1,
                $home->rankOfCode($region->code),
                -Trigram::score($region, 'score'),
                -Trigram::score($region, 'closeness'),
                $region->level->value,
                $region->search_name,
            ],
            'region' => $region,
        ], $regions);

        usort($ranked, static fn (array $a, array $b): int => $a['sort'] <=> $b['sort']);
        $regions = array_slice(array_column($ranked, 'region'), 0, self::LIMIT);

        return $this->withParents($regions);
    }

    /**
     * @return list<Region>
     */
    private function candidates(string $text, ?RegionLevel $level, HomeRegion $home): array
    {
        [$match, $bindings] = Trigram::match($text);
        $home = $home->regencyCode ?? $home->provinceCode;

        $query = Region::query()
            ->select(['code', 'parent_code', 'level', 'name', 'search_name'])
            ->selectRaw('word_similarity(?, search_name) AS score', [$text])
            ->selectRaw('similarity(?, search_name) AS closeness', [$text])
            ->whereRaw($match, $bindings)
            ->when($level instanceof RegionLevel, static fn (Builder $where): Builder => $where->where('level', $level?->value))
            ->orderByRaw('CASE WHEN search_name = ? THEN 0 ELSE 1 END', [$text]);

        if ($home !== null) {
            $query->orderByRaw('CASE WHEN code = ? OR code LIKE ? THEN 0 ELSE 1 END', [$home, $home.'.%']);
        }

        return array_values($query->orderByDesc('score')->orderBy('level')->orderBy('search_name')->limit(self::LIMIT * 2)->get()->all());
    }

    /**
     * @param  list<Region>  $regions
     * @return list<RegionResult>
     */
    private function withParents(array $regions): array
    {
        $codes = [];

        foreach ($regions as $region) {
            foreach (self::ancestorCodes($region->code) as $code) {
                $codes[$code] = true;
            }
        }

        /** @var array<string, Region> $parents */
        $parents = $codes === [] ? [] : Region::query()
            ->select(['code', 'level', 'name'])
            ->whereIn('code', array_keys($codes))
            ->get()
            ->keyBy('code')
            ->all();

        return array_map(static function (Region $region) use ($parents): array {
            $chain = [];

            foreach (self::ancestorCodes($region->code) as $code) {
                if (isset($parents[$code])) {
                    $chain[] = ['code' => $code, 'name' => $parents[$code]->name, 'level' => $parents[$code]->level->value];
                }
            }

            return [
                'code' => $region->code,
                'name' => $region->name,
                'level' => $region->level->value,
                'path' => implode(', ', [$region->name, ...array_reverse(array_column($chain, 'name'))]),
                'parents' => $chain,
            ];
        }, $regions);
    }

    /**
     * Codes of the parents of `$code`, province first (`33.04.01.2001` → `33`, `33.04`, `33.04.01`).
     *
     * @return list<string>
     */
    private static function ancestorCodes(string $code): array
    {
        $parts = explode('.', $code);
        $codes = [];

        for ($i = 1, $n = count($parts); $i < $n; $i++) {
            $codes[] = implode('.', array_slice($parts, 0, $i));
        }

        return $codes;
    }
}
