<?php

declare(strict_types=1);

namespace App\Modules\Analitik\Staff\Support;

use App\Http\Frontend\PublicRoute;
use App\Modules\Pendaftaran\Access\AccessLink;

/**
 * Readable names of the public pages: CountVisit stores the route name without its language prefix (D-238), staff
 * read the name in lang AnalitikAdmin.pages. A page without a line here is counted under "Halaman lain"; a test
 * checks that every public page has one, so a new public page also adds its name.
 */
final class PublicPageNames
{
    /** Route name => line of lang AnalitikAdmin.pages (route names hold dots, which lang files read as nesting). */
    public const array LINES = [
        PublicRoute::HOME => 'home',
        'situs.persyaratan' => 'requirements',
        'situs.jadwal' => 'schedule',
        'situs.tanya-jawab' => 'questions',
        'situs.panduan' => 'guide',
        'pendaftaran.formulir' => 'form',
        'pendaftaran.selesai' => 'formDone',
        AccessLink::ROUTE => 'privateLink',
        AccessLink::STATUS_ROUTE => 'status',
        'cek-status.data' => 'statusData',
        'cek-status.ubah' => 'statusEdit',
        'cek-status.kartu' => 'statusCard',
        'kartu.periksa' => 'cardCheck',
        'pengumuman.publik' => 'announcements',
        'pengumuman.publik.baca' => 'announcement',
    ];

    /** The page's name for staff, or null for a page that is not (or no longer) known. */
    public static function label(string $route): ?string
    {
        $line = self::LINES[$route] ?? null;

        return $line === null ? null : (string) __('AnalitikAdmin.pages.'.$line);
    }
}
