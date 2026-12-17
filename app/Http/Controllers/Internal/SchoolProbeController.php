<?php

declare(strict_types=1);

namespace App\Http\Controllers\Internal;

use App\Central\Models\School;
use App\Tenancy\Models\IsolationProbe;
use App\Tenancy\Tasks\PrefixStorageTask;
use App\Tenancy\Tasks\SwitchSchoolDatabaseTask;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

/**
 * INTERNAL, local and testing only (routes/web.php): reports which school, database, cache prefix and storage
 * root served the request. The isolation suite uses it to prove that nothing leaks between requests.
 */
final class SchoolProbeController
{
    public function __invoke(): JsonResponse
    {
        $school = School::current();

        /** @var array{root?: string} $disk */
        $disk = Storage::disk(PrefixStorageTask::DISK)->getConfig();

        return new JsonResponse([
            'school' => $school?->slug,
            'probes' => IsolationProbe::query()->count(),
            'database' => SwitchSchoolDatabaseTask::currentDatabase(),
            'cache_prefix' => cache()->getPrefix(),
            'storage_root' => $disk['root'] ?? null,
        ]);
    }
}
