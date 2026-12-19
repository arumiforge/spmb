<?php

declare(strict_types=1);

namespace App\Modules\Situs\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Props of the public home page `Situs/Beranda` (D-235). With Situs off only `hero` and `links.register` are filled.
 */
#[TypeScript]
final class BerandaData extends Data
{
    /**
     * @param  list<BerandaSectionData>  $sections
     * @param  list<WaveData>  $waves
     * @param  list<BerandaKeyDateData>  $keyDates
     * @param  list<string>  $steps
     * @param  list<BerandaPhotoData>  $photos
     */
    public function __construct(
        public BerandaHeroData $hero,
        #[DataCollectionOf(BerandaSectionData::class)]
        public array $sections,
        public ?string $academicYear,
        #[DataCollectionOf(WaveData::class)]
        public array $waves,
        #[DataCollectionOf(BerandaKeyDateData::class)]
        public array $keyDates,
        #[LiteralTypeScriptType("Array<'registration' | 'documents' | 'test' | 'interview' | 'announcement' | 'reregistration'>")]
        public array $steps,
        #[DataCollectionOf(BerandaPhotoData::class)]
        public array $photos,
        public WaveLinksData $links,
    ) {}
}
