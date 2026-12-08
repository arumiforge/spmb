<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Services;

use DateTimeImmutable;
use DateTimeInterface;
use Modules\Pendaftaran\Models\RegistrationWaveModel;

/**
 * Waves by time (D-121): which wave a registration saved now belongs to (the server decides, never the
 * form), and the status a wave shows. Times are WIB, the app time zone.
 */
class WaveResolver
{
    public const NOT_OPEN = 'belum_dibuka';
    public const OPEN     = 'aktif';
    public const CLOSED   = 'ditutup';
    public const FINISHED = 'selesai';

    public function __construct(private ?RegistrationWaveModel $waves = null)
    {
        $this->waves ??= model(RegistrationWaveModel::class, false);
    }

    /**
     * The active wave of the year whose opening and closing times cover $at (default: now), or null.
     *
     * @return array<string, mixed>|null
     */
    public function resolve(int $academicYearId, ?DateTimeInterface $at = null): ?array
    {
        $time = self::time($at);

        return $this->waves->where('academic_year_id', $academicYearId)
            ->where('is_active', 1)
            ->where('opens_at <=', $time)
            ->where('closes_at >=', $time)
            ->orderBy('opens_at', 'ASC')
            ->first();
    }

    /**
     * The next active wave of the year that opens after $at, or null (for "registration opens on …").
     *
     * @return array<string, mixed>|null
     */
    public function next(int $academicYearId, ?DateTimeInterface $at = null): ?array
    {
        return $this->waves->where('academic_year_id', $academicYearId)
            ->where('is_active', 1)
            ->where('opens_at >', self::time($at))
            ->orderBy('opens_at', 'ASC')
            ->first();
    }

    /**
     * Status shown for a wave (D-121): belum_dibuka before it opens; aktif while open (switched on and
     * not full); ditutup when switched off or full during its time, and after closing until the last of
     * its later dates (announcement, re-registration end) has passed; selesai after that.
     *
     * @param array<string, mixed> $wave
     */
    public function status(array $wave, ?DateTimeInterface $now = null, ?bool $full = null): string
    {
        $time = self::time($now);

        if ($time < (string) $wave['opens_at']) {
            return self::NOT_OPEN;
        }

        if ($time <= (string) $wave['closes_at']) {
            $full ??= $this->waves->isFull($wave);

            return (int) $wave['is_active'] === 1 && ! $full ? self::OPEN : self::CLOSED;
        }

        $last = max(array_filter([
            (string) ($wave['announcement_at'] ?? ''),
            (string) ($wave['reregistration_ends_at'] ?? ''),
        ], static fn (string $value): bool => $value !== '') ?: ['']);

        return $last !== '' && $time <= $last ? self::CLOSED : self::FINISHED;
    }

    private static function time(?DateTimeInterface $at): string
    {
        return ($at ?? new DateTimeImmutable('now'))->format('Y-m-d H:i:s');
    }
}
