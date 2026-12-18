<?php

declare(strict_types=1);

namespace App\Central\Schools\Provisioning;

use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Central\Schools\Provisioning\Models\ProvisioningRun;
use App\Central\Schools\Provisioning\Models\ProvisioningStepRecord;
use App\Central\Schools\SchoolChanges;
use App\Enums\SchoolStatus;
use App\Platform\Audit\Contracts\AuditActor;
use App\Platform\Audit\Contracts\AuditActorResolver;
use App\Tenancy\SchoolDatabaseManager;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Provisions schools (D-219): one code path for the wizard (queued, ProvisionSchool) and `spmb:school:create`
 * (synchronous). start() writes the school (status `provisioning`), the run and its steps; run() executes the steps
 * of ProvisioningSteps in order from the first one that is not done, stops at the first failure (step and run
 * `failed`, a short plain reason) and, when all are done, makes the school `active`. retry() reopens a failed run.
 */
final readonly class Provisioner
{
    public const string CONSOLE_ACTOR = 'spmb:school:create';

    private const int REASON_LENGTH = 300;

    public function __construct(
        private ProvisioningSteps $steps,
        private SchoolDatabaseManager $databases,
        private AuditActorResolver $actors,
        private SchoolChanges $changes,
    ) {}

    public function start(NewSchool $input, ?PlatformUser $by = null): ProvisioningRun
    {
        return DB::connection('central')->transaction(function () use ($input, $by): ProvisioningRun {
            $school = School::query()->create([
                'slug' => $input->slug,
                'name' => $input->name,
                'status' => SchoolStatus::Provisioning,
                'database_name' => $this->databases->databaseNameFor($input->slug),
            ]);

            $this->changes->created($school, ['preset' => $input->preset, 'hosts' => $input->hosts]);

            $run = ProvisioningRun::query()->create([
                'school_id' => $school->id,
                'started_by' => $by?->id,
                'status' => RunStatus::Pending,
                'options' => $input->options(),
            ]);

            $this->syncStepRows($run);

            return $run;
        });
    }

    /**
     * Runs the steps that are not done yet. `$onStep` receives each finished step (for console output).
     *
     * @param  (Closure(ProvisioningStepRecord): void)|null  $onStep
     * @return bool whether every step is done
     */
    public function run(ProvisioningRun $run, ?Closure $onStep = null): bool
    {
        if ($run->status === RunStatus::Done) {
            return true;
        }

        $actor = $run->starter instanceof PlatformUser
            ? AuditActor::platformUser($run->starter->id, $run->starter->name)
            : AuditActor::console(self::CONSOLE_ACTOR);

        /** @var bool */
        return $this->actors->actingAs($actor, fn (): bool => $this->runSteps($run, $onStep));
    }

    /**
     * Reopens a failed run: its failed step (and any step added to the registry since) runs again from the start.
     */
    public function retry(ProvisioningRun $run): bool
    {
        if ($run->status !== RunStatus::Failed) {
            return false;
        }

        $run->steps()->where('status', StepStatus::Failed)->update([
            'status' => StepStatus::Pending,
            'error' => null,
            'finished_at' => null,
        ]);

        $run->forceFill(['status' => RunStatus::Pending, 'finished_at' => null])->save();
        $this->syncStepRows($run);

        return true;
    }

    /**
     * @param  (Closure(ProvisioningStepRecord): void)|null  $onStep
     */
    private function runSteps(ProvisioningRun $run, ?Closure $onStep): bool
    {
        $this->syncStepRows($run);
        $run->forceFill(['status' => RunStatus::Running, 'started_at' => $run->started_at ?? CarbonImmutable::now()])->save();

        /** @var array<string, ProvisioningStepRecord> $records */
        $records = $run->steps()->get()->keyBy('key')->all();

        foreach ($this->steps->all() as $step) {
            $record = $records[$step->key()];

            if ($record->status === StepStatus::Done) {
                continue;
            }

            $run->forceFill(['current_step' => $step->key()])->save();
            $record->forceFill(['status' => StepStatus::Running, 'started_at' => CarbonImmutable::now(), 'error' => null])->save();

            try {
                $school = School::query()->findOrFail($run->school_id);
                $message = $step->run($school, $run);
            } catch (Throwable $exception) {
                School::forgetCurrent();
                report($exception);

                $record->forceFill([
                    'status' => StepStatus::Failed,
                    'finished_at' => CarbonImmutable::now(),
                    'error' => self::reason($exception),
                ])->save();
                $run->forceFill(['status' => RunStatus::Failed, 'finished_at' => CarbonImmutable::now()])->save();

                if ($onStep instanceof Closure) {
                    $onStep($record);
                }

                return false;
            }

            $record->forceFill([
                'status' => StepStatus::Done,
                'finished_at' => CarbonImmutable::now(),
                'message' => mb_substr($message, 0, 500),
            ])->save();

            if ($onStep instanceof Closure) {
                $onStep($record);
            }
        }

        $school = School::query()->findOrFail($run->school_id);

        if ($school->status === SchoolStatus::Provisioning) {
            $this->changes->setStatus($school, SchoolStatus::Active);
        }

        $run->forceFill(['status' => RunStatus::Done, 'current_step' => null, 'finished_at' => CarbonImmutable::now()])->save();

        return true;
    }

    /**
     * Adds a pending row for every registry step the run does not have yet, and keeps positions in registry order.
     */
    private function syncStepRows(ProvisioningRun $run): void
    {
        foreach ($this->steps->all() as $position => $step) {
            $record = ProvisioningStepRecord::query()->firstOrNew(['run_id' => $run->id, 'key' => $step->key()]);

            if (! $record->exists) {
                $record->status = StepStatus::Pending;
            }

            $record->position = $position;
            $record->save();
        }
    }

    /**
     * A short reason for the log: a step's own message as is; otherwise the first line only (a database error
     * without its SQL and bound values, which could hold a password hash), cut to a few hundred characters.
     */
    public static function reason(Throwable $exception): string
    {
        if ($exception instanceof ProvisioningFailed) {
            return mb_substr($exception->getMessage(), 0, self::REASON_LENGTH);
        }

        $message = $exception instanceof QueryException && $exception->getPrevious() instanceof Throwable
            ? $exception->getPrevious()->getMessage()
            : $exception->getMessage();

        $line = trim(strtok($message, "\n") ?: '');

        return mb_substr(class_basename($exception).($line !== '' ? ': '.$line : ''), 0, self::REASON_LENGTH);
    }
}
