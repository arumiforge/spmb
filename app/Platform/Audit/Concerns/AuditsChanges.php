<?php

declare(strict_types=1);

namespace App\Platform\Audit\Concerns;

use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\Contracts\Auditable;
use App\Platform\Audit\ModelAuditor;
use Illuminate\Database\Eloquent\Model;

/**
 * Writes an audit row for every create, update, delete, force delete and restore of the model (D-184). The model
 * implements App\Platform\Audit\Contracts\Auditable; what is logged and where is described in ModelAuditor. A model
 * holding income (or any attribute that must never leave its screen, D-126/D-161) lists it in
 * auditExcludedAttributes().
 *
 * Only Eloquent model events are seen: mass updates (`Model::query()->update(...)`) and raw queries are not logged,
 * so audited data is changed through models.
 *
 * @phpstan-require-implements Auditable
 *
 * @phpstan-require-extends Model
 */
trait AuditsChanges // @phpstan-ignore trait.unused (only test models use it until R3 adds the first audited school model)
{
    public static function bootAuditsChanges(): void
    {
        static::created(static function (Model $model): void {
            self::writeAudit($model, AuditEvent::Created);
        });

        static::updated(static function (Model $model): void {
            self::writeAudit($model, AuditEvent::Updated);
        });

        static::deleted(static function (Model $model): void {
            $forced = ! method_exists($model, 'isForceDeleting') || $model->isForceDeleting() === true;
            $soft = method_exists($model, 'getDeletedAtColumn');

            self::writeAudit($model, $soft && $forced ? AuditEvent::ForceDeleted : AuditEvent::Deleted);
        });

        static::registerModelEvent('restored', static function (Model $model): void {
            self::writeAudit($model, AuditEvent::Restored);
        });
    }

    private static function writeAudit(Model $model, AuditEvent $event): void
    {
        if ($model instanceof Auditable) {
            resolve(ModelAuditor::class)->record($model, $event);
        }
    }
}
