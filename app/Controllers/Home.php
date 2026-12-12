<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Libraries\BrandingAssets;
use App\Libraries\Inertia\Inertia;
use App\Libraries\Inertia\PublicProps;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Situs\Services\PublicSite;

/**
 * Public home page (FR-WEB-01, overhaul stage 7): React page `Situs/Beranda`, rendered on the server (D-142).
 * Hero with the registration state, the steps, the wave timeline, requirements and Q&A teasers, contacts with
 * the map; ticker and popup come with the PublicLayout chrome. Works with any set of modules switched on:
 * sections of switched-off modules are left out (their props are empty or null).
 * Props: app/Modules/Situs/Pages/situs/types.ts (BerandaProps).
 */
class Home extends BaseController
{
    /**
     * Questions shown on the home page before "Lihat semua".
     */
    public const QUESTIONS = 4;

    public function index(): ResponseInterface
    {
        $modules     = service('modules');
        $pendaftaran = $modules->isEnabled('Pendaftaran');
        $situs       = $modules->isEnabled('Situs');
        $banner      = PublicSite::banner();
        $schoolName  = (string) setting('School.name');

        $intro = match ($banner['state'] ?? null) {
            null      => lang('SitusPublik.home.introGuide'),
            'open'    => lang('SitusPublik.home.introOpen'),
            'offline' => lang('SitusPublik.home.introOffline'),
            default   => lang('SitusPublik.home.introClosed'),
        };

        $slides = [];

        foreach (BrandingAssets::heroSlides() as $url) {
            $slides[] = ['src' => $url, 'alt' => lang('App.altUploadedSlide', [$schoolName])];
        }

        return Inertia::render('Situs/Beranda', PublicProps::with([
            'hero' => [
                'intro'  => $intro,
                'banner' => $banner !== null && $banner['state'] !== 'closed' ? $banner : null,
                'slides' => $slides,
            ],
            'steps'     => $pendaftaran,
            'waves'     => $situs ? PublicSite::waves() : [],
            'documents' => $situs ? PublicSite::documents() : [],
            'questions' => $situs ? PublicSite::questions(self::QUESTIONS) : [],
            'map'       => PublicSite::map(),
            'links'     => PublicSite::links(),
        ], home: true), lang: PublicProps::lang(['SitusPublik']), viewData: PublicProps::seo(null, lang('SitusPublik.home.description', [$schoolName])), ssr: true);
    }
}
