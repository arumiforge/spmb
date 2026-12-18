<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Enums;

/** When a document is asked for (`document_types.due_self`, `due_assisted`, D-118). */
enum DocumentDue: string
{
    case Registration = 'registration';
    case Reregistration = 'reregistration';
    case None = 'none';

    public function label(): string
    {
        return match ($this) {
            self::Registration => 'Saat mendaftar',
            self::Reregistration => 'Saat daftar ulang',
            self::None => 'Tidak diminta',
        };
    }
}
