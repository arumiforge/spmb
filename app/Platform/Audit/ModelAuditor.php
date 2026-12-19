<?php

declare(strict_types=1);

namespace App\Platform\Audit;

use App\Central\Models\School;
use App\Platform\Audit\Contracts\Auditable;
use Illuminate\Database\Eloquent\Casts\AsEncryptedArrayObject;
use Illuminate\Database\Eloquent\Casts\AsEncryptedCollection;
use Illuminate\Database\Eloquent\Model;

/**
 * Turns a model event into an audit row (used by App\Platform\Audit\Concerns\AuditsChanges, D-184):
 *  - only changed attributes are logged (created: all set attributes, deleted: the last state);
 *  - sensitive attributes (encrypted or hashed casts, hidden attributes, auditSensitiveAttributes()) are logged as
 *    the word "diubah" in both old and new values, never their value;
 *  - excluded attributes (auditExcludedAttributes(), e.g. income, D-126/D-161), the primary key and the
 *    created/updated/deleted timestamps are never logged; an update that touches nothing else writes no row.
 * Models on the `tenant` connection log to the school's `audit_logs`; all others to `central_audit_logs` (with the
 * current school's id, if any).
 */
final readonly class ModelAuditor
{
    public const string MASK = 'diubah';

    public function __construct(private AuditLogger $logger) {}

    public function record(Model&Auditable $model, AuditEvent $event): void
    {
        [$old, $new] = match ($event) {
            AuditEvent::Created => [null, $this->values($model, array_keys($model->getAttributes()))],
            AuditEvent::Updated => $this->changes($model),
            AuditEvent::Deleted, AuditEvent::ForceDeleted => [$this->values($model, array_keys($model->getAttributes())), null],
            default => [null, null],
        };

        if ($event === AuditEvent::Updated && $new === []) {
            return;
        }

        $type = $model->getMorphClass();
        $key = $model->getKey();
        $id = is_int($key) || is_string($key) ? $key : null;

        if ($this->connectionOf($model) === 'tenant') {
            $this->logger->school($event, $type, $id, $old, $new);

            return;
        }

        // A central row that belongs to a school (subscription, support grant, …) names that school even when it is
        // changed from the platform host, where no school is current.
        $school = School::current();
        $ownSchool = $model->getAttribute('school_id');
        $schoolId = $school instanceof School ? $school->id : (is_string($ownSchool) ? $ownSchool : null);
        $this->logger->central($event, $type, $id, $old, $new, $schoolId);
    }

    /**
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    private function changes(Model&Auditable $model): array
    {
        $keys = array_keys($model->getChanges());

        $before = clone $model;
        $before->setRawAttributes(array_replace($model->getAttributes(), $model->getPrevious()));

        return [$this->values($before, $keys), $this->values($model, $keys)];
    }

    /**
     * @param  list<int|string>  $keys
     * @return array<string, mixed>
     */
    private function values(Model $model, array $keys): array
    {
        $skipped = $this->skipped($model);
        $sensitive = $this->sensitive($model);
        $values = [];

        foreach ($keys as $key) {
            $key = (string) $key;

            if (in_array($key, $skipped, true)) {
                continue;
            }

            $values[$key] = in_array($key, $sensitive, true) ? self::MASK : $model->getAttributeValue($key);
        }

        return $values;
    }

    /**
     * @return list<string>
     */
    private function skipped(Model $model): array
    {
        $skipped = [$model->getKeyName(), $model->getCreatedAtColumn(), $model->getUpdatedAtColumn()];

        if (method_exists($model, 'getDeletedAtColumn')) {
            $skipped[] = $model->getDeletedAtColumn();
        }

        if ($model instanceof Auditable) {
            $skipped = [...$skipped, ...$model->auditExcludedAttributes()];
        }

        return array_values(array_filter($skipped, is_string(...)));
    }

    /**
     * @return list<string>
     */
    private function sensitive(Model $model): array
    {
        $sensitive = $model->getHidden();

        foreach ($model->getCasts() as $attribute => $cast) {
            if (str_starts_with($cast, 'encrypted')
                || str_starts_with($cast, 'hashed')
                || str_starts_with($cast, AsEncryptedArrayObject::class)
                || str_starts_with($cast, AsEncryptedCollection::class)) {
                $sensitive[] = $attribute;
            }
        }

        if ($model instanceof Auditable) {
            $sensitive = [...$sensitive, ...$model->auditSensitiveAttributes()];
        }

        return array_values($sensitive);
    }

    private function connectionOf(Model $model): string
    {
        $name = $model->getConnectionName() ?? config('database.default');

        return is_string($name) ? $name : '';
    }
}
