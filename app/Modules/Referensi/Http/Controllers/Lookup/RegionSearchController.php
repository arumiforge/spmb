<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Http\Controllers\Lookup;

use App\Modules\Referensi\Enums\RegionLevel;
use App\Modules\Referensi\Search\HomeRegion;
use App\Modules\Referensi\Search\RegionSearch;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * GET /wilayah/cari?q=&tingkat=1..4 — public region search for the address on the registration form (D-111): at
 * most 20 regions with their parents, the school's own regency and province first. A text shorter than three
 * letters gives an empty list. Cacheable for an hour (route middleware `cache.headers`).
 */
final class RegionSearchController
{
    /** Searches per visitor IP per minute (as on `react`). */
    public const int PER_MINUTE = 60;

    /** Seconds a browser may keep an answer. */
    public const int MAX_AGE = 3600;

    public function __invoke(Request $request, RegionSearch $search, SchoolSettings $settings): JsonResponse
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:200'],
            'tingkat' => ['nullable', Rule::enum(RegionLevel::class)],
        ]);

        $results = $search->search(
            $request->string('q')->toString(),
            $request->enum('tingkat', RegionLevel::class),
            HomeRegion::fromCode($settings->get('school.identity.region_code')),
        );

        return response()->json(['data' => $results]);
    }
}
