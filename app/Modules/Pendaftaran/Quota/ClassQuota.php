<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Quota;

use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassType;
use LogicException;

/**
 * The optional quota of a class (`class_types.quota`, D-255, R7-2): the class's registrations in one academic year
 * that are not cancelled count (deleted ones never count), as for wave quotas. A class without a quota is never full.
 *
 * The public form shows a full class as "Penuh" and refuses it; the submit checks again with lockAndCheck() inside its
 * transaction (class row `FOR UPDATE`), so two last applicants cannot both pass. Staff (backup form, class moves,
 * restore) are never refused: they call lockAndCheck() too and warn that the class is now over its quota (D-047).
 * Stateless (Octane-safe).
 */
final readonly class ClassQuota
{
    /** Whether `$class` reached its quota in `$year`. */
    public function isFull(ClassType $class, AcademicYear|int $year): bool
    {
        return $class->quota !== null && $this->count($class->id, $year) >= $class->quota;
    }

    /**
     * Ids of the classes with a quota that is reached in `$year` (one query, for option lists).
     *
     * @return list<int>
     */
    public function fullClassIds(AcademicYear|int $year): array
    {
        /** @var array<int, int> $quotas */
        $quotas = ClassType::query()->whereNotNull('quota')->pluck('quota', 'id')->all();

        if ($quotas === []) {
            return [];
        }

        /** @var array<int, int> $counts */
        $counts = Registration::query()
            ->where('academic_year_id', $this->yearId($year))
            ->whereIn('class_type_id', array_keys($quotas))
            ->where('status', '!=', RegistrationStatus::Cancelled->value)
            ->groupBy('class_type_id')
            ->selectRaw('class_type_id, count(*) as aggregate')
            ->pluck('aggregate', 'class_type_id')
            ->all();

        $full = [];

        foreach ($quotas as $id => $quota) {
            if ((int) ($counts[$id] ?? 0) >= (int) $quota) {
                $full[] = (int) $id;
            }
        }

        return $full;
    }

    /**
     * isFull() inside the caller's transaction with the class row locked (`FOR UPDATE`) until it ends, so the count
     * stays right while the caller adds or moves a registration.
     *
     * @throws LogicException when no transaction is open
     */
    public function lockAndCheck(ClassType $class, AcademicYear|int $year): bool
    {
        if (ClassType::query()->getConnection()->transactionLevel() === 0) {
            throw new LogicException('lockAndCheck() runs only inside a transaction.');
        }

        $locked = ClassType::withTrashed()->whereKey($class->id)->lockForUpdate()->first() ?? $class;

        return $this->isFull($locked, $year);
    }

    private function count(int $classId, AcademicYear|int $year): int
    {
        return Registration::query()
            ->where('academic_year_id', $this->yearId($year))
            ->where('class_type_id', $classId)
            ->where('status', '!=', RegistrationStatus::Cancelled->value)
            ->count();
    }

    private function yearId(AcademicYear|int $year): int
    {
        return $year instanceof AcademicYear ? $year->id : $year;
    }
}
