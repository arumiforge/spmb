<?php

declare(strict_types=1);

namespace App\Modules\Situs\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A coming date of the current year's waves on the home page ("Pendaftaran Gelombang 2 dibuka"). */
#[TypeScript]
final class BerandaKeyDateData extends Data
{
    public function __construct(
        #[LiteralTypeScriptType("'opens' | 'closes' | 'announcement' | 'reregistration'")]
        public string $key,
        public string $wave,
        public WaveMomentData $moment,
    ) {}
}
