<?php

declare(strict_types=1);

namespace App\Central\Billing\Enums;

use App\Enums\SchoolStatus;
use App\Support\Enums\HasValues;

/**
 * Lifecycle of a school's subscription (D-168, D-230). Stored as `text` + CHECK in central `subscriptions.status`.
 * The daily tick moves a lapsed subscription grace → read_only → suspended → archived (D-231); `schools.status`
 * follows it through schoolStatus().
 */
enum SubscriptionStatus: string
{
    use HasValues;

    case Trial = 'trial';
    case Active = 'active';
    case Grace = 'grace';
    case ReadOnly = 'read_only';
    case Suspended = 'suspended';
    case Archived = 'archived';

    /** Platform Admin screens may use these words (technical terms are allowed there). */
    public function label(): string
    {
        return match ($this) {
            self::Trial => 'Masa coba',
            self::Active => 'Aktif',
            self::Grace => 'Masa tenggang',
            self::ReadOnly => 'Hanya-baca',
            self::Suspended => 'Dihentikan',
            self::Archived => 'Diarsipkan',
        };
    }

    /**
     * The coarse `schools.status` this subscription status means (D-230).
     */
    public function schoolStatus(): SchoolStatus
    {
        return match ($this) {
            self::Trial, self::Active, self::Grace, self::ReadOnly => SchoolStatus::Active,
            self::Suspended => SchoolStatus::Suspended,
            self::Archived => SchoolStatus::Archived,
        };
    }

    /**
     * Whether the school is paid up or in its trial (no lapse).
     */
    public function isCurrent(): bool
    {
        return $this === self::Trial || $this === self::Active;
    }

    /**
     * Statuses a Platform Admin may move a subscription to by hand, and where from (D-230).
     *
     * @return list<self>
     */
    public function manualSources(): array
    {
        return match ($this) {
            self::Active => [self::Trial, self::Grace, self::ReadOnly, self::Suspended, self::Archived],
            self::Suspended => [self::Trial, self::Active, self::Grace, self::ReadOnly],
            self::Archived => [self::Suspended],
            self::Trial, self::Grace, self::ReadOnly => [],
        };
    }
}
