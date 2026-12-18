<?php

declare(strict_types=1);

namespace App\Modules\Situs\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A moment of a wave on the public pages, worked out on the server in the school's time zone and the page language
 * (D-235), so the server and the browser render the same text: `iso` for `<time dateTime>` (with the school's
 * offset), `date` ("Senin, 4 Januari 2027") and `time` ("08.00 WIB").
 */
#[TypeScript]
final class WaveMomentData extends Data
{
    public function __construct(
        public string $iso,
        public string $date,
        public string $time,
    ) {}
}
