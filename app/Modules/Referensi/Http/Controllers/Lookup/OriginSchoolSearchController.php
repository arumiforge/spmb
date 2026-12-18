<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Http\Controllers\Lookup;

use App\Modules\Referensi\Enums\SchoolLevel;
use App\Modules\Referensi\Search\HomeRegion;
use App\Modules\Referensi\Search\OriginSchoolSearch;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * GET /sekolah-asal/cari?q=&tingkat= — public origin school search for the registration form (no account, D-008):
 * the school's own list and the national list, at most 20, throttled per visitor (PER_MINUTE). A text shorter than
 * three letters gives an empty list. Never cached: the school's own list can change any time.
 */
final class OriginSchoolSearchController
{
    /** Searches per visitor IP per minute (as on `react`). */
    public const int PER_MINUTE = 30;

    public function __invoke(Request $request, OriginSchoolSearch $search, SchoolSettings $settings): JsonResponse
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:200'],
            'tingkat' => ['nullable', Rule::enum(SchoolLevel::class)],
        ]);

        $results = $search->search(
            $request->string('q')->toString(),
            $request->enum('tingkat', SchoolLevel::class),
            HomeRegion::fromCode($settings->get('school.identity.region_code')),
        );

        return response()->json(['data' => $results])->header('Cache-Control', 'no-store, private');
    }
}
