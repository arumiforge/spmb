<?php

declare(strict_types=1);

namespace Modules\DaftarUlang\Libraries;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\I18n\Time;
use Modules\Pengumuman\Models\AdmissionResultModel;
use Modules\Pengumuman\Models\AnnouncementModel;

/**
 * Who may re-register (D-160): a registration that is not cancelled or deleted, whose admission result has a
 * placed outcome (Config\Pengumuman::$placedOutcomes, default "diterima") and is visible to the applicant, i.e.
 * approved or published and attached to a result announcement that is visible now (D-156). The same rule the
 * status page uses, so staff never re-register a child the parent has not been told about.
 *
 * Shared interface of overhaul stage 15: every package (lookup, workspace, lists, dashboard) uses this class.
 */
final class Eligibility
{
    /**
     * Restricts a builder on `registrations` (aliased or not) to eligible registrations. Joins
     * `admission_results` as `er` and `announcements` as `ea`; callers may select from both.
     */
    public static function apply(BaseBuilder $builder, string $registrations = 'registrations', ?string $now = null): BaseBuilder
    {
        $now ??= Time::now()->toDateTimeString();

        return $builder
            ->join('admission_results er', "er.registration_id = {$registrations}.id", 'inner')
            ->join('announcements ea', 'ea.id = er.announcement_id', 'inner')
            ->where("{$registrations}.status !=", 'cancelled')
            ->where("{$registrations}.deleted_at", null)
            ->whereIn('er.status', [AdmissionResultModel::APPROVED, AdmissionResultModel::PUBLISHED])
            ->whereIn('er.outcome', self::placedOutcomes() ?: ['-'])
            ->where('ea.kind', AnnouncementModel::RESULT)
            ->whereIn('ea.status', [AnnouncementModel::APPROVED, AnnouncementModel::PUBLISHED])
            ->where('ea.deleted_at', null)
            ->where('ea.publish_at IS NOT NULL')
            ->where('ea.publish_at <=', $now);
    }

    /**
     * Whether one registrations row (id, status, deleted_at) may re-register now.
     *
     * @param array<string, mixed> $registration
     */
    public static function allows(array $registration): bool
    {
        if (($registration['status'] ?? '') === 'cancelled' || ! empty($registration['deleted_at'])) {
            return false;
        }

        $result = model(AdmissionResultModel::class, false)->visibleForRegistration((int) $registration['id']);

        return $result !== null && in_array((string) $result['outcome'], self::placedOutcomes(), true);
    }

    /**
     * @return list<string>
     */
    public static function placedOutcomes(): array
    {
        return array_values(array_map('strval', (array) setting('Pengumuman.placedOutcomes')));
    }
}
