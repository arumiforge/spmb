<?php

declare(strict_types=1);

namespace App\Modules\Situs\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A photo of the school (setting `school.branding.hero_photos`). The intrinsic size of an upload is not stored, so
 * `width`/`height` give the box ratio the page reserves (no layout shift); the image covers that box.
 */
#[TypeScript]
final class BerandaPhotoData extends Data
{
    public function __construct(
        public string $src,
        public int $width,
        public int $height,
    ) {}
}
