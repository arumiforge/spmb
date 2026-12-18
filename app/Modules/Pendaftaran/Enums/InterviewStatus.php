<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Enums;

use App\Support\Enums\HasValues;

/**
 * Interview area status (`registrations.interview_status`).
 */
enum InterviewStatus: string
{
    use HasValues;

    case Belum = 'belum';
    case DalamProses = 'dalam_proses';
    case Selesai = 'selesai';
    case PengecualianDisetujui = 'pengecualian_disetujui';

    public function label(): string
    {
        return match ($this) {
            self::Belum => 'Belum',
            self::DalamProses => 'Dalam proses',
            self::Selesai => 'Selesai',
            self::PengecualianDisetujui => 'Pengecualian disetujui',
        };
    }
}
