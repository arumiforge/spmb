<?php

declare(strict_types=1);

namespace App\Central\Schools\Provisioning\Models;

use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Central\Schools\Provisioning\RunStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Provisioning of one school (central database, D-219): the wizard's choices, the overall status and its steps.
 *
 * @property int $id
 * @property string $school_id
 * @property int|null $started_by Platform Admin who started it; null from the console
 * @property RunStatus $status
 * @property string|null $current_step
 * @property array{preset?: string|null, hosts?: list<string>, admin_name?: string|null, admin_email?: string|null, plan_id?: string|null} $options
 * @property string|null $temporary_password the Super Admin's first password (encrypted cast) until revealed once
 * @property CarbonImmutable|null $password_revealed_at
 * @property CarbonImmutable|null $invited_at
 * @property CarbonImmutable|null $started_at
 * @property CarbonImmutable|null $finished_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read School $school
 * @property-read PlatformUser|null $starter
 * @property-read Collection<int, ProvisioningStepRecord> $steps
 */
#[Connection('central')]
#[Fillable(['school_id', 'started_by', 'status', 'current_step', 'options'])]
#[Hidden(['temporary_password'])]
#[Table(name: 'provisioning_runs')]
class ProvisioningRun extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => RunStatus::class,
            'options' => 'array',
            'temporary_password' => 'encrypted',
            'password_revealed_at' => 'immutable_datetime',
            'invited_at' => 'immutable_datetime',
            'started_at' => 'immutable_datetime',
            'finished_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /**
     * One of the wizard's choices as a string, or null.
     */
    public function option(string $key): ?string
    {
        $value = $this->options[$key] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * @return list<string>
     */
    public function hosts(): array
    {
        $hosts = $this->options['hosts'] ?? [];

        return array_values(array_filter($hosts, is_string(...)));
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * @return BelongsTo<PlatformUser, $this>
     */
    public function starter(): BelongsTo
    {
        return $this->belongsTo(PlatformUser::class, 'started_by');
    }

    /**
     * @return HasMany<ProvisioningStepRecord, $this>
     */
    public function steps(): HasMany
    {
        return $this->hasMany(ProvisioningStepRecord::class, 'run_id')->orderBy('position');
    }
}
