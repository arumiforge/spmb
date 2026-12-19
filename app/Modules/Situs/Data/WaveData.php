<?php

declare(strict_types=1);

namespace App\Modules\Situs\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A registration wave as the public sees it (App\Modules\Situs\Support\WaveSchedule): the name in the page language
 * (Indonesian when not translated), the state from RegistrationWave::status() (`upcoming`, `open`, `closed` until
 * the announcement and re-registration are over, `finished`), opening and closing moments, the quota when one is
 * set, and the dated stages.
 */
#[TypeScript]
final class WaveData extends Data
{
    /**
     * @param  list<WaveStageData>  $stages
     */
    public function __construct(
        public int $id,
        public string $name,
        public ?string $description,
        #[LiteralTypeScriptType("'upcoming' | 'open' | 'closed' | 'finished'")]
        public string $state,
        public WaveMomentData $opens,
        public WaveMomentData $closes,
        public ?int $quota,
        #[DataCollectionOf(WaveStageData::class)]
        public array $stages,
    ) {}
}
