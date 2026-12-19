<?php

declare(strict_types=1);

namespace App\Modules\Situs\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One stage of a wave on /jadwal: registration, test, announcement or re-registration (the stages of the school's
 * flow that have a date, D-228). `start` alone is a single moment; `start` and `end` a period; neither means the
 * date is not set yet (`pending`: the test schedule is announced later, D-121).
 */
#[TypeScript]
final class WaveStageData extends Data
{
    public function __construct(
        #[LiteralTypeScriptType("'registration' | 'test' | 'announcement' | 'reregistration'")]
        public string $key,
        public ?WaveMomentData $start,
        public ?WaveMomentData $end,
        #[LiteralTypeScriptType("'past' | 'current' | 'upcoming' | 'unscheduled'")]
        public string $state,
        public bool $pending = false,
    ) {}
}
