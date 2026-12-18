<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Http\Controllers\Platform;

use App\Modules\Referensi\Data\Platform\DatasetVersionData;
use App\Modules\Referensi\Data\Platform\LevelCountData;
use App\Modules\Referensi\Data\Platform\ReferenceCountsData;
use App\Modules\Referensi\Data\Platform\ReferenceSearchData;
use App\Modules\Referensi\Enums\RegionLevel;
use App\Modules\Referensi\Enums\SchoolLevel;
use App\Modules\Referensi\Models\ReferenceSchool;
use App\Modules\Referensi\Models\ReferenceVersion;
use App\Modules\Referensi\Models\Region;
use App\Modules\Referensi\Search\HomeRegion;
use App\Modules\Referensi\Search\ReferenceSchoolSearch;
use App\Modules\Referensi\Search\RegionSearch;
use App\Modules\Referensi\Search\Trigram;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Platform Admin page of the shared reference database (`/referensi` on the central hosts, read-only): the loaded
 * dataset versions, row counts per region level and per school level, a search over regions and national schools,
 * and how to update the data (`php artisan referensi:import`). No write actions.
 *
 * The counts are cached in the central cache for CACHE_SECONDS under a key that holds the dataset versions, so an
 * import (which writes new versions) shows its numbers at once.
 *
 * @phpstan-type CachedCounts array{regions: array<int|string, int>, schools: array<int|string, int>, inactive: int}
 */
final class ReferenceOverviewController
{
    public const string CACHE_PREFIX = 'referensi:platform:counts:';

    public const int CACHE_SECONDS = 600;

    public const string IMPORT_COMMAND = 'php artisan referensi:import';

    public function __invoke(Request $request, RegionSearch $regions, ReferenceSchoolSearch $schools): Response
    {
        $versions = ReferenceVersion::query()->orderBy('dataset')->get();
        $query = mb_substr(trim($request->string('q')->toString()), 0, Trigram::MAX_QUERY);

        return Inertia::render('Referensi/Platform/Index', [
            'title' => __('ReferensiPlatform.title'),
            'description' => __('ReferensiPlatform.intro'),
            'breadcrumbs' => [
                ['label' => __('ReferensiPlatform.crumb')],
            ],
            'versions' => array_values($versions->map(DatasetVersionData::fromModel(...))->all()),
            'counts' => fn (): ReferenceCountsData => $this->counts($versions),
            'importCommand' => self::IMPORT_COMMAND,
            'minLength' => RegionSearch::MIN_LENGTH,
            'search' => static fn (): ?ReferenceSearchData => $query === '' ? null : new ReferenceSearchData(
                query: $query,
                regions: $regions->search($query, null, new HomeRegion),
                schools: $schools->search($query),
            ),
        ]);
    }

    /**
     * Key of the cached counts for these dataset versions (central cache: no school is current on a central host).
     *
     * @param  Collection<int, ReferenceVersion>  $versions
     */
    public static function cacheKey(Collection $versions): string
    {
        $parts = $versions->map(static fn (ReferenceVersion $version): string => implode('|', [
            $version->dataset,
            $version->version,
            $version->imported_at?->toIso8601String() ?? '',
        ]));

        return self::CACHE_PREFIX.sha1($parts->implode(';'));
    }

    /**
     * @param  Collection<int, ReferenceVersion>  $versions
     */
    private function counts(Collection $versions): ReferenceCountsData
    {
        /** @var CachedCounts $counts */
        $counts = Cache::remember(self::cacheKey($versions), self::CACHE_SECONDS, static fn (): array => [
            'regions' => self::grouped(Region::query()->toBase()->selectRaw('level, count(*) AS total')->groupBy('level')->pluck('total', 'level')),
            'schools' => self::grouped(ReferenceSchool::query()->toBase()->selectRaw('level, count(*) AS total')->groupBy('level')->pluck('total', 'level')),
            'inactive' => ReferenceSchool::query()->where('is_active', false)->count(),
        ]);

        $schoolLevels = array_values(array_filter(
            SchoolLevel::cases(),
            static fn (SchoolLevel $level): bool => isset($counts['schools'][$level->value]),
        ));

        return new ReferenceCountsData(
            regions: array_map(static fn (RegionLevel $level): LevelCountData => new LevelCountData(
                (string) $level->value,
                $level->label(),
                $counts['regions'][$level->value] ?? 0,
            ), RegionLevel::cases()),
            schools: array_map(static fn (SchoolLevel $level): LevelCountData => new LevelCountData(
                $level->value,
                $level->label(),
                $counts['schools'][$level->value],
            ), $schoolLevels),
            inactiveSchools: $counts['inactive'],
        );
    }

    /**
     * @param  Collection<array-key, mixed>  $totals  count per level
     * @return array<int|string, int>
     */
    private static function grouped(Collection $totals): array
    {
        return $totals->map(static fn (mixed $total): int => is_numeric($total) ? (int) $total : 0)->all();
    }
}
