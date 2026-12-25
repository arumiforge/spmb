<?php

declare(strict_types=1);

namespace App\Modules\Situs\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Props of the public guide for applicants (`situs.panduan`, D-235): links to the pages it mentions, in the page
 * language, each null while the page does not exist (registration form: R11) or is switched off.
 * `resultStatusUrl` is Cek Status, only while Pengumuman is on: it opens the part about the day of the results.
 */
#[TypeScript]
final class PanduanPendaftaranData extends Data
{
    public function __construct(
        public ?string $requirementsUrl,
        public ?string $scheduleUrl,
        public ?string $registerUrl,
        public ?string $qnaUrl,
        public ?string $resultStatusUrl,
        public ?string $announcementsUrl,
    ) {}
}
