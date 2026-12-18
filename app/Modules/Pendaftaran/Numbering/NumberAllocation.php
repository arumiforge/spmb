<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Numbering;

/**
 * A number issued by a RegistrationNumberStrategy: the formatted number, the counter value it used, the counter scope
 * (`year:<id>` or `all`) and the `{G}`/`{K}` values it was formatted with (stored by the caller in
 * `initial_wave_number` and `initial_class_code`, D-242).
 */
final readonly class NumberAllocation
{
    public function __construct(
        public string $number,
        public int $counter,
        public string $scope,
        public int $waveNumber,
        public int $classCode,
    ) {}
}
