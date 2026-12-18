<?php

declare(strict_types=1);

namespace App\Modules\Situs\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Links of the home and schedule pages in the page language, each null when its page does not exist for the school:
 * `register` once R11's form route is there, `requirements` and `schedule` while Situs is on (D-235).
 */
#[TypeScript]
final class WaveLinksData extends Data
{
    public function __construct(
        public ?string $register,
        public ?string $requirements,
        public ?string $schedule,
    ) {}
}
