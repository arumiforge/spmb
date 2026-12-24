<?php

declare(strict_types=1);

namespace App\Modules\Situs\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Props of the public schedule page `Situs/Jadwal` (D-235): the current academic year (`code`, e.g. `2027/2028`, or
 * null when none is set), the school's own introduction (`site.schedule.intro`, D-264; null: the standard text), its active waves in time order, the school's time zone name (WIB, WITA or WIT) and the
 * links of the page.
 */
#[TypeScript]
final class JadwalData extends Data
{
    /**
     * @param  list<WaveData>  $waves
     */
    public function __construct(
        public ?string $academicYear,
        public ?string $intro,
        #[DataCollectionOf(WaveData::class)]
        public array $waves,
        public string $zone,
        public WaveLinksData $links,
    ) {}
}
