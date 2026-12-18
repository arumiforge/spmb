<?php

declare(strict_types=1);

namespace App\Modules\Berkas\Enums;

use App\Support\Enums\HasValues;

/**
 * Status of one document of a registration (`student_documents.status`, D-118).
 */
enum StudentDocumentStatus: string
{
    use HasValues;

    case Belum = 'belum';
    case Diunggah = 'diunggah';
    case Diterima = 'diterima';
    case Ditolak = 'ditolak';
    case PerluDiperbaiki = 'perlu_diperbaiki';

    public function label(): string
    {
        return match ($this) {
            self::Belum => 'Belum diunggah',
            self::Diunggah => 'Sudah diunggah',
            self::Diterima => 'Diterima',
            self::Ditolak => 'Ditolak',
            self::PerluDiperbaiki => 'Perlu diperbaiki',
        };
    }
}
