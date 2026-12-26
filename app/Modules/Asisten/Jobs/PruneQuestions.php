<?php

declare(strict_types=1);

namespace App\Modules\Asisten\Jobs;

use App\Central\Models\School;
use App\Modules\Asisten\Models\AsistenQuestion;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;

/**
 * Deletes questions of the current school older than `asisten.retention_days`, and its daily counts after a month.
 * Dispatched every night for each school where the module is on (AsistenServiceProvider::schedule). Tenant aware like
 * every queued job.
 */
final class PruneQuestions implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public const int DEFAULT_DAYS = 180;

    public function __construct()
    {
        $this->onQueue('low');
    }

    public function handle(SchoolSettings $settings): void
    {
        if (! School::current() instanceof School) {
            return;
        }

        $days = $settings->get('asisten.retention_days');
        $days = is_int($days) && $days > 0 ? $days : self::DEFAULT_DAYS;

        AsistenQuestion::query()->toBase()->where('created_at', '<', now()->subDays($days))->delete();
        DB::connection('tenant')->table('asisten_usage')->where('date', '<', now()->subDays(31)->toDateString())->delete();
    }
}
