<?php

declare(strict_types=1);

namespace App\Platform\Audit\Models;

use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\Contracts\AuditActorType;
use App\Platform\Audit\Exceptions\AppendOnlyViolation;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * Common shape of the audit log tables (D-184). Rows are append-only: saving an existing row, deleting it and mass
 * updates/deletes through Eloquent throw App\Platform\Audit\Exceptions\AppendOnlyViolation. Only `created_at` is kept.
 *
 * Values in `old_values`/`new_values` are maps of attribute (or setting key) to value; sensitive attributes hold the
 * word "diubah" instead of a value, excluded attributes are absent (App\Platform\Audit\Concerns\AuditsChanges).
 *
 * @property int $id
 * @property AuditEvent $event
 * @property string $auditable_type
 * @property string|null $auditable_id
 * @property array<string, mixed>|null $old_values
 * @property array<string, mixed>|null $new_values
 * @property AuditActorType $actor_type
 * @property string|null $actor_id
 * @property string|null $actor_name
 * @property string|null $support_session_id
 * @property string|null $request_id
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property CarbonImmutable $created_at
 */
#[Guarded(['id'])]
#[UseEloquentBuilder(AppendOnlyBuilder::class)]
abstract class AuditRecord extends Model
{
    public const null UPDATED_AT = null;

    /**
     * @param  array{touch?: bool|null}  $options
     */
    #[Override]
    public function save(array $options = []): bool
    {
        if ($this->exists) {
            throw AppendOnlyViolation::for($this->getTable(), 'update');
        }

        return parent::save($options);
    }

    #[Override]
    public function delete(): never
    {
        throw AppendOnlyViolation::for($this->getTable(), 'delete');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event' => AuditEvent::class,
            'old_values' => 'array',
            'new_values' => 'array',
            'actor_type' => AuditActorType::class,
            'created_at' => 'immutable_datetime',
        ];
    }
}
