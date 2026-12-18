<?php

declare(strict_types=1);

namespace App\Central\Support;

use App\Central\Support\Models\SupportSession;

/**
 * Data of the "Mode bantuan" banner (D-209), shared as the page prop `support` by EnsureSupportSession while a
 * support session is valid; absent otherwise. Only the Platform Admin's name, the role and the end times: no school
 * or children's data.
 */
final class SupportBanner
{
    /**
     * `title` and `message` are ready to show, so the banner needs no translation group on the page.
     *
     * @return array{title: string, message: string, platformUserName: string, role: string, roleLabel: string, grantUntil: string, sessionId: string}
     */
    public static function data(SupportSession $session): array
    {
        $grant = $session->grant;

        $timezone = config('app.display_timezone');
        $until = $grant->until->copy()->setTimezone(is_string($timezone) && $timezone !== '' ? $timezone : 'UTC');
        $message = strtr((string) __('Dukungan.banner.detail'), [
            '{name}' => $session->platformUser->name,
            '{role}' => $grant->role->label(),
            '{until}' => $until->translatedFormat('j F Y H:i'),
        ]);

        return [
            'title' => (string) __('Dukungan.banner.title'),
            'message' => $message,
            'platformUserName' => $session->platformUser->name,
            'role' => $grant->role->value,
            'roleLabel' => $grant->role->label(),
            'grantUntil' => $grant->until->toIso8601String(),
            'sessionId' => $session->id,
        ];
    }
}
