<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Http\Controllers\Lookup;

use App\Modules\Referensi\Search\RegionDirectory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * GET /wilayah/daftar?induk=<code> — the provinces (no `induk`) or the children of a region, for the address
 * selects of the registration form (D-111). 404 for an unknown parent. Cacheable by the browser (route middleware
 * `cache.headers`, with an ETag): the list changes only with a reference import.
 */
final class RegionListController
{
    /** Lists per visitor IP per minute (as on `react`). */
    public const int PER_MINUTE = 120;

    /** Seconds a browser may keep a list. */
    public const int MAX_AGE = 86400;

    public function __invoke(Request $request, RegionDirectory $regions): JsonResponse
    {
        $children = $regions->children($request->string('induk')->toString());

        abort_if($children === null, 404);

        return response()->json(['data' => $children]);
    }
}
