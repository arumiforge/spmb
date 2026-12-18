<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Availability;

use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\RegistrationWave;
use Carbon\CarbonImmutable;

/**
 * Outcome of RegistrationAvailability (D-243). When open: the current academic year and the open wave the form uses.
 * When closed: the first failing reason, its friendly message (the gate's own text for ClosedReason::Gate) and, when
 * known, the next wave's opening time in the school's time zone.
 */
final readonly class AvailabilityResult
{
    private function __construct(
        public bool $open,
        public ?ClosedReason $reason = null,
        public ?string $message = null,
        public ?CarbonImmutable $nextOpening = null,
        public ?AcademicYear $academicYear = null,
        public ?RegistrationWave $wave = null,
    ) {}

    public static function open(AcademicYear $year, RegistrationWave $wave): self
    {
        return new self(open: true, academicYear: $year, wave: $wave);
    }

    public static function closed(
        ClosedReason $reason,
        ?CarbonImmutable $nextOpening = null,
        ?string $message = null,
        ?AcademicYear $year = null,
        ?RegistrationWave $wave = null,
    ): self {
        return new self(false, $reason, $message ?? $reason->message(), $nextOpening, $year, $wave);
    }

    /**
     * "Pendaftaran berikutnya dibuka …" with the date, time and zone (WIB, WITA, WIT) in the current language, or
     * null when no next opening is known.
     */
    public function nextOpeningMessage(): ?string
    {
        if (! $this->nextOpening instanceof CarbonImmutable) {
            return null;
        }

        $zone = $this->nextOpening->getTimezone()->getName();

        return (string) __('PendaftaranAturan.nextOpening', [
            'date' => $this->nextOpening->translatedFormat('j F Y'),
            'time' => $this->nextOpening->format('H.i'),
            'zone' => (string) __('PendaftaranAturan.zone.'.str_replace('/', '_', $zone)),
        ]);
    }
}
