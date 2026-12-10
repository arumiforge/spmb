<?php

declare(strict_types=1);

namespace Modules\Situs\Controllers;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use App\Libraries\Inertia\PublicProps;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Situs\Services\PublicSite;

/**
 * Public information pages for parents and students (FR-WEB-01, FR-WEB-02), React pages rendered on the server
 * (overhaul stage 7, D-142): `Situs/Persyaratan`, `Situs/Jadwal`, `Situs/TanyaJawab`. Props:
 * app/Modules/Situs/Pages/situs/types.ts.
 */
class Situs extends BaseController
{
    public function persyaratan(): ResponseInterface
    {
        $modules = service('modules');

        return self::page('Situs/Persyaratan', 'persyaratan', [
            'documents' => PublicSite::documents(),
            'berkasOn'  => $modules->isEnabled('Berkas'),
            'kartuOn'   => $modules->isEnabled('Kartu'),
        ]);
    }

    public function jadwal(): ResponseInterface
    {
        return self::page('Situs/Jadwal', 'jadwal', [
            'waves'  => PublicSite::waves(),
            'banner' => PublicSite::banner(),
        ]);
    }

    /**
     * Public questions and answers grouped by topic (D-072), with an in-page search (D-097). With no published
     * question the page shows an empty state (and the menu link is hidden).
     */
    public function tanyaJawab(): ResponseInterface
    {
        return self::page('Situs/TanyaJawab', 'tanyaJawab', [
            'topics' => PublicSite::questions(),
        ]);
    }

    /**
     * @param string               $key   Section of the SitusPublik language file (title, description)
     * @param array<string, mixed> $props
     */
    private static function page(string $component, string $key, array $props): ResponseInterface
    {
        $title = lang('SitusPublik.' . $key . '.title');

        return Inertia::render($component, PublicProps::with([
            ...$props,
            'academicYear' => AcademicYearModel::currentCode(),
            'map'          => PublicSite::map(),
            'links'        => PublicSite::links(),
        ]), lang: PublicProps::lang(['SitusPublik']), viewData: PublicProps::seo($title, lang('SitusPublik.' . $key . '.description', [(string) setting('School.name')])), ssr: true);
    }
}
