<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Enums;

/**
 * What a wave's quota does (`registration_waves.quota_mode`, D-047, D-121): nothing, close the public form when the
 * quota is reached, or limit only the public (online) form to `online_quota`.
 */
enum QuotaMode: string
{
    case None = 'none';
    case Close = 'close';
    case OnlineLimit = 'online_limit';

    public function label(): string
    {
        return match ($this) {
            self::None => 'Tidak dibatasi',
            self::Close => 'Tutup saat kuota penuh',
            self::OnlineLimit => 'Batasi pendaftaran online',
        };
    }
}
