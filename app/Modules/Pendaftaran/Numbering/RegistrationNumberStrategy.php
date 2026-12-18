<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Numbering;

use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use Illuminate\Container\Attributes\Bind;
use LogicException;

/**
 * Issues registration numbers (D-031, D-242), chosen by the school setting `registration.number.strategy`. `pattern`
 * is the only strategy so far (PatternNumberStrategy); a school-specific one (D-169 layer 4) would be bound here
 * through a selector reading that setting.
 *
 * The wave and class are the ones of the registration at issue: the caller stores NumberAllocation::$waveNumber and
 * NumberAllocation::$classCode in `initial_wave_number` and `initial_class_code` (the frozen `{G}` and `{K}`).
 */
#[Bind(PatternNumberStrategy::class)]
interface RegistrationNumberStrategy
{
    /**
     * The next number of the wave's academic year. Must run inside the caller's transaction on the `tenant`
     * connection, so a rolled-back registration uses no number.
     *
     * @throws LogicException when no transaction is open
     * @throws RegistrationNumbersExhausted when the next counter value no longer fits the pattern
     */
    public function allocate(RegistrationWave $wave, ClassType $classType): NumberAllocation;

    /**
     * Whether one more number can still be issued in the year (closing rule "nomor habis", D-243). Reads without a
     * lock; allocate() decides inside the transaction.
     */
    public function hasNext(AcademicYear $year): bool;
}
