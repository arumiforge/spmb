<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Checklist\Items;

use App\Modules\Pengaturan\Models\RegistrationWave;

/**
 * At least one switched-on wave of the current academic year that is open or not open yet: its closing time has not
 * passed (RegistrationWave::status() is NotOpen or Open for such a wave, unless it is full, which Pendaftaran counts).
 */
final class WaveItem extends PengaturanItem
{
    public function key(): string
    {
        return 'wave';
    }

    public function permission(): string
    {
        return 'pengaturan.pendaftaran';
    }

    public function route(): string
    {
        return 'pengaturan.gelombang';
    }

    public function done(): bool
    {
        return RegistrationWave::query()
            ->active()
            ->where('closes_at', '>=', now())
            ->whereHas('academicYear', static fn ($year) => $year->where('is_current', true))
            ->exists();
    }
}
