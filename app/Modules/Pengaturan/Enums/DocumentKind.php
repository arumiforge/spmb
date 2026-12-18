<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Enums;

/** How a document is handed in (`document_types.kind`, D-118): uploaded as a file, or brought to school on paper. */
enum DocumentKind: string
{
    case Upload = 'upload';
    case Paper = 'paper';

    public function label(): string
    {
        return match ($this) {
            self::Upload => 'Diunggah',
            self::Paper => 'Dibawa ke sekolah',
        };
    }
}
