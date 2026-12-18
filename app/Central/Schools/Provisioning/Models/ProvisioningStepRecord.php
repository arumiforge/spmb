<?php

declare(strict_types=1);

namespace App\Central\Schools\Provisioning\Models;

use App\Central\Schools\Provisioning\StepStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * State of one step of a provisioning run (central `provisioning_steps`, D-219). `message` is the step's log line,
 * `error` a short plain reason when it failed; neither ever holds a password or other secret.
 *
 * @property int $id
 * @property int $run_id
 * @property string $key
 * @property int $position
 * @property StepStatus $status
 * @property CarbonImmutable|null $started_at
 * @property CarbonImmutable|null $finished_at
 * @property string|null $message
 * @property string|null $error
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read ProvisioningRun $run
 */
#[Connection('central')]
#[Fillable(['run_id', 'key', 'position', 'status', 'started_at', 'finished_at', 'message', 'error'])]
#[Table(name: 'provisioning_steps')]
class ProvisioningStepRecord extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => StepStatus::class,
            'started_at' => 'immutable_datetime',
            'finished_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<ProvisioningRun, $this>
     */
    public function run(): BelongsTo
    {
        return $this->belongsTo(ProvisioningRun::class, 'run_id');
    }
}
