<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Checklist\Items;

use App\Central\Models\School;
use App\Platform\Settings\Contracts\SchoolSettings;

/**
 * The school's identity: a name (the setting, else the school record's name), an address and a way to reach the
 * school (phone, WhatsApp or email).
 */
final class IdentityItem extends PengaturanItem
{
    public function key(): string
    {
        return 'identity';
    }

    public function permission(): string
    {
        return 'pengaturan.sekolah';
    }

    public function route(): string
    {
        return 'pengaturan.sekolah';
    }

    public function done(): bool
    {
        $settings = resolve(SchoolSettings::class);
        $filled = static fn (string $key): bool => is_string($value = $settings->get($key)) && trim($value) !== '';
        $school = School::current();

        $named = $filled('school.identity.name') || ($school instanceof School && trim($school->name) !== '');

        return $named
            && $filled('school.identity.address')
            && ($filled('school.identity.phone') || $filled('school.identity.whatsapp') || $filled('school.identity.email'));
    }
}
