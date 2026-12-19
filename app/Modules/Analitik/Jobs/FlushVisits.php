<?php

declare(strict_types=1);

namespace App\Modules\Analitik\Jobs;

use App\Central\Models\School;
use App\Modules\Analitik\Support\AnalitikVisitorCounts;
use App\Modules\Analitik\Support\VisitBuffer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Connection;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\DB;

/**
 * Writes the buffered visit counters of the current school (VisitBuffer) into `analytics_daily` and
 * `analytics_daily_breakdowns` (D-236), on the `low` queue, every few minutes for each school where Analitik is on
 * (AnalitikServiceProvider::schedule). Tenant aware like every queued job: it runs for the school that dispatched it.
 *
 * Per day the buffer is moved into the pending counters in one Valkey step, the pending counters are added to the
 * tables in one transaction (INSERT … ON CONFLICT DO UPDATE SET x = x + excluded.x), and only then forgotten. A failed
 * write keeps them pending for the next run (no count lost); one run per school at a time (no count added twice).
 */
#[Tries(1)]
final class FlushVisits implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public const string QUEUE = 'low';

    public function __construct()
    {
        $this->onQueue(self::QUEUE);
    }

    /**
     * @return list<object>
     */
    public function middleware(): array
    {
        // The lock goes through the school's cache prefix, so it is per school.
        return [new WithoutOverlapping('analitik-flush')->dontRelease()->expireAfter(600)];
    }

    public function handle(VisitBuffer $buffer): void
    {
        $school = School::current();

        if (! $school instanceof School) {
            return;
        }

        $schoolId = $school->id;

        foreach ($buffer->days($schoolId) as $day) {
            $counters = $buffer->take($schoolId, $day);

            if ($counters !== []) {
                $this->write($day, $counters);
            }

            $buffer->settle($schoolId, $day);
        }

        AnalitikVisitorCounts::forget();
    }

    /**
     * @param  array<string, int>  $counters
     */
    private function write(string $day, array $counters): void
    {
        $breakdowns = [];

        foreach ($counters as $field => $count) {
            $breakdown = VisitBuffer::breakdown($field);

            if ($breakdown === null) {
                continue;
            }

            [$dimension, $value] = $breakdown;
            $key = $dimension->value."\0".$value;
            $breakdowns[$key] = [
                'date' => $day,
                'dimension' => $dimension->value,
                'value' => $value,
                'views' => ($breakdowns[$key]['views'] ?? 0) + $count,
            ];
        }

        $connection = DB::connection('tenant');

        $connection->transaction(static function (Connection $connection) use ($day, $counters, $breakdowns): void {
            $views = $counters[VisitBuffer::VIEWS] ?? 0;
            $visitors = $counters[VisitBuffer::VISITORS] ?? 0;

            if ($views > 0 || $visitors > 0) {
                $connection->table('analytics_daily')->upsert(
                    [['date' => $day, 'page_views' => $views, 'visitors' => $visitors, 'updated_at' => now()]],
                    ['date'],
                    [
                        'page_views' => $connection->raw('analytics_daily.page_views + excluded.page_views'),
                        'visitors' => $connection->raw('analytics_daily.visitors + excluded.visitors'),
                        'updated_at' => $connection->raw('excluded.updated_at'),
                    ],
                );
            }

            foreach (array_chunk(array_values($breakdowns), 500) as $chunk) {
                $connection->table('analytics_daily_breakdowns')->upsert(
                    $chunk,
                    ['date', 'dimension', 'value'],
                    ['views' => $connection->raw('analytics_daily_breakdowns.views + excluded.views')],
                );
            }
        });
    }
}
