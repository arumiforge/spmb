<?php

declare(strict_types=1);

namespace App\Modules\Tes\Scheduling;

use Illuminate\Support\Facades\Cache;

/**
 * The state of the last automatic scheduling run, kept in the cache. The cache is prefixed per school by the tenant
 * switch, so each school only ever sees its own run. Holds counts only, never applicant data.
 *
 * @phpstan-type Run array{state: string, placed: int, left_over: int, wave: string|null, from: string, started_at: string, finished_at: string|null}
 */
final class LastRun
{
    public const string RUNNING = 'running';

    public const string DONE = 'done';

    public const string FAILED = 'failed';

    private const string KEY = 'tes:penjadwalan:terakhir';

    private const int TTL_DAYS = 30;

    /**
     * @return Run|null
     */
    public static function get(): ?array
    {
        $run = Cache::get(self::KEY);

        return is_array($run) && isset($run['state']) ? $run : null; // @phpstan-ignore return.type
    }

    public static function start(?string $wave, string $from): void
    {
        self::put(['state' => self::RUNNING, 'placed' => 0, 'left_over' => 0, 'wave' => $wave, 'from' => $from, 'started_at' => now()->toIso8601String(), 'finished_at' => null]);
    }

    public static function finish(string $state, int $placed = 0, int $leftOver = 0): void
    {
        $run = self::get() ?? ['wave' => null, 'from' => '', 'started_at' => now()->toIso8601String()];

        self::put([
            'state' => $state,
            'placed' => $placed,
            'left_over' => $leftOver,
            'wave' => $run['wave'],
            'from' => $run['from'],
            'started_at' => $run['started_at'],
            'finished_at' => now()->toIso8601String(),
        ]);
    }

    /**
     * @param  Run  $run
     */
    private static function put(array $run): void
    {
        Cache::put(self::KEY, $run, now()->addDays(self::TTL_DAYS));
    }
}
