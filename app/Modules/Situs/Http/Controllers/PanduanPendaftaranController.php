<?php

declare(strict_types=1);

namespace App\Modules\Situs\Http\Controllers;

use App\Modules\Situs\Data\PanduanPendaftaranData;
use App\Modules\Situs\Support\Seo\SitePages;
use App\Platform\Settings\Contracts\SchoolSettings;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public guide for applicants (`situs.panduan`, /panduan-pendaftaran; /panduan belongs to Panduan, R20; D-235):
 * how to register, which documents to prepare and what happens next. The texts are in lang/<locale>/SitusPanduan.php;
 * the page links to the requirements, the schedule, the questions and the registration form only while they exist.
 */
final class PanduanPendaftaranController
{
    /** Route of the public registration form (R11). */
    public const string REGISTER_ROUTE = 'pendaftaran.formulir';

    public function __invoke(SchoolSettings $settings): Response
    {
        return Inertia::render('Situs/PanduanPendaftaran', [
            'guide' => new PanduanPendaftaranData(
                requirementsUrl: SitePages::localizedUrl('situs.persyaratan'),
                scheduleUrl: SitePages::localizedUrl('situs.jadwal'),
                registerUrl: SitePages::localizedUrl(self::REGISTER_ROUTE),
                qnaUrl: $settings->get('site.qna.enabled') === true ? SitePages::localizedUrl('situs.tanya-jawab') : null,
            ),
        ]);
    }
}
