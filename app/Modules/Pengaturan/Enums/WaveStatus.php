<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Enums;

/** Derived status of a registration wave (D-121); never stored. See RegistrationWave::status(). */
enum WaveStatus: string
{
    case NotOpen = 'not_open';
    case Open = 'open';
    case Closed = 'closed';
    case Finished = 'finished';

    public function label(): string
    {
        return match ($this) {
            self::NotOpen => 'Belum dibuka',
            self::Open => 'Dibuka',
            self::Closed => 'Ditutup',
            self::Finished => 'Selesai',
        };
    }
}
