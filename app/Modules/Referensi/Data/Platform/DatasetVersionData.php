<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Data\Platform;

use App\Modules\Referensi\Models\ReferenceVersion;
use Spatie\LaravelData\Data;

/** One loaded reference list (`reference_versions`): dataset key, version and when it was imported (ISO 8601). */
final class DatasetVersionData extends Data
{
    public function __construct(
        public string $dataset,
        public string $version,
        public ?string $importedAt,
    ) {}

    public static function fromModel(ReferenceVersion $version): self
    {
        return new self($version->dataset, $version->version, $version->imported_at?->toIso8601String());
    }
}
