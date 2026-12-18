<?php

declare(strict_types=1);

namespace App\Platform\Audit\Listeners;

use App\Central\Models\School;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\AuditLogger;
use App\Platform\Settings\Contracts\SettingScope;
use App\Platform\Settings\Events\SettingChanged;
use App\Tenancy\Exceptions\NoCurrentSchool;

/**
 * Audits every setting change (rewrite plan §5, D-184): school settings in the school's `audit_logs`, platform and
 * plan settings in `central_audit_logs`. Event `setting_changed`, auditable type `setting`, auditable id the key,
 * values `{key: value}` as the settings store gives them (secrets already masked). The actor is the event's.
 */
final readonly class RecordSettingChange
{
    public const string AUDITABLE_TYPE = 'setting';

    public function __construct(private AuditLogger $logger) {}

    public function handle(SettingChanged $event): void
    {
        $old = [$event->key => $event->old];
        $new = [$event->key => $event->new];

        if ($event->scope !== SettingScope::School) {
            $this->logger->central(AuditEvent::SettingChanged, self::AUDITABLE_TYPE, $event->key, $old, $new, $event->schoolId, $event->actor);

            return;
        }

        $write = function () use ($event, $old, $new): void {
            $this->logger->school(AuditEvent::SettingChanged, self::AUDITABLE_TYPE, $event->key, $old, $new, $event->actor);
        };

        $current = School::current();

        if ($event->schoolId === null || ($current instanceof School && $current->id === $event->schoolId)) {
            if (! $current instanceof School) {
                throw NoCurrentSchool::forConnection('tenant');
            }

            $write();

            return;
        }

        $school = School::query()->find($event->schoolId);

        if (! $school instanceof School) {
            throw NoCurrentSchool::forConnection('tenant');
        }

        $school->execute($write);
    }
}
