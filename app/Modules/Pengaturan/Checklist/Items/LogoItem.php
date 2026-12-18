<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Checklist\Items;

use App\Platform\Settings\Contracts\SchoolSettings;

/** A school logo is uploaded (square or landscape, `school.branding.logo_*`). */
final class LogoItem extends PengaturanItem
{
    public const array SETTINGS = ['school.branding.logo_square', 'school.branding.logo_landscape'];

    public function key(): string
    {
        return 'logo';
    }

    public function permission(): string
    {
        return 'pengaturan.sekolah';
    }

    public function route(): string
    {
        return 'pengaturan.tampilan';
    }

    public function done(): bool
    {
        $settings = resolve(SchoolSettings::class);

        foreach (self::SETTINGS as $key) {
            $value = $settings->get($key);

            if (is_string($value) && $value !== '') {
                return true;
            }
        }

        return false;
    }
}
