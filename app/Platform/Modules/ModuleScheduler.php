<?php

declare(strict_types=1);

namespace App\Platform\Modules;

use App\Central\Models\School;
use App\Enums\SchoolStatus;
use Illuminate\Console\Scheduling\Schedule;

/**
 * Scheduled jobs of modules (D-147, D-185). The scheduler is central: ModulesServiceProvider hands the Schedule to
 * every module's schedule() once, and a module runs its per-school work through eachSchool(), which visits every
 * active school where the module is on, with that school current:
 *
 *     public function schedule(Schedule $schedule): void
 *     {
 *         $schedule->call(fn () => $this->forEachSchool(fn () => SendReminders::dispatch()))
 *             ->name('pesan:pengingat')->dailyAt('07:00')->onOneServer();
 *     }
 *
 * Jobs dispatched inside the callback carry the school (queues are tenant aware).
 */
final readonly class ModuleScheduler
{
    public function __construct(private ModuleRegistry $registry) {}

    public function register(Schedule $schedule): void
    {
        foreach ($this->registry->all() as $module) {
            $module->schedule($schedule);
        }
    }

    /**
     * Runs `$callback` for every active school where `$module` is on, with the school current.
     *
     * @param  callable(School): mixed  $callback
     */
    public function eachSchool(string $module, callable $callback): void
    {
        School::query()
            ->where('status', SchoolStatus::Active)
            ->orderBy('slug')
            ->each(static function (School $school) use ($module, $callback): void {
                $school->execute(static function () use ($school, $module, $callback): void {
                    if (resolve(ModuleManager::class)->isEnabled($module)) {
                        $callback($school);
                    }
                });
            });
    }
}
