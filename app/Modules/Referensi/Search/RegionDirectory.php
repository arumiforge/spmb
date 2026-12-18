<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Search;

use App\Modules\Referensi\Enums\RegionLevel;
use App\Modules\Referensi\Models\Region;

/**
 * Regions for the address selects of the registration form (D-111): the provinces, or the children of one region,
 * sorted by name without the leading "Kabupaten"/"Kota" (so cities sit among the regencies). Reads only; stateless.
 *
 * @phpstan-type RegionItem array{code: string, name: string, level: int}
 */
final readonly class RegionDirectory
{
    /** Shape of a region code of any level (`33`, `33.04`, `33.04.01`, `33.04.01.2001`). */
    public const string CODE_PATTERN = '/^\d{2}(?:\.\d{2}(?:\.\d{2}(?:\.\d{4})?)?)?$/';

    /**
     * The provinces when `$parent` is empty, else the children of `$parent`; null when `$parent` is not a known
     * region.
     *
     * @return list<RegionItem>|null
     */
    public function children(?string $parent): ?array
    {
        $parent = trim((string) $parent);

        if ($parent !== '' && (preg_match(self::CODE_PATTERN, $parent) !== 1 || ! Region::query()->whereKey($parent)->exists())) {
            return null;
        }

        $regions = Region::query()
            ->select(['code', 'level', 'name'])
            ->when(
                $parent === '',
                static fn ($query) => $query->where('level', RegionLevel::Province->value),
                static fn ($query) => $query->where('parent_code', $parent),
            )
            ->get()
            ->map(static fn (Region $region): array => [
                'code' => $region->code,
                'name' => $region->name,
                'level' => $region->level->value,
            ])
            ->all();

        usort($regions, static fn (array $a, array $b): int => [self::sortKey($a['name']), $a['name']] <=> [self::sortKey($b['name']), $b['name']]);

        return $regions;
    }

    private static function sortKey(string $name): string
    {
        return mb_strtolower(preg_replace('/^(?:kabupaten|kota)\s+/iu', '', $name) ?? $name);
    }
}
