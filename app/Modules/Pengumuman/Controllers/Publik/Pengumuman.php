<?php

declare(strict_types=1);

namespace Modules\Pengumuman\Controllers\Publik;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use App\Libraries\Inertia\PublicProps;
use App\Libraries\Locales;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Pengumuman\Models\AnnouncementModel;
use Modules\Pengumuman\Services\AnnouncementPresenter;

/**
 * Public announcements (overhaul stage 13, D-124, D-156), React pages rendered on the server (D-142, D-149):
 * `Pengumuman/PublikPengumuman` (/pengumuman, newest publish time first, 10 a page, `?halaman=`) and
 * `Pengumuman/PublikPengumumanDetail` (/pengumuman/<slug>), in Indonesian, English and Arabic (D-109; untranslated
 * texts fall back to Indonesian). Only visible announcements are shown (AnnouncementModel::visible(): approved or
 * published AND publish time reached, checked now); drafts, scheduled and deleted ones answer 404 and appear
 * nowhere. A result announcement shows only its general text and points to Cek Status: never names or results.
 */
class Pengumuman extends BaseController
{
    public const PER_PAGE = 10;

    public function index(): ResponseInterface
    {
        $total    = model(AnnouncementModel::class, false)->visible()->countAllResults();
        $lastPage = max(1, (int) ceil($total / self::PER_PAGE));
        $asked    = $this->request->getGet('halaman');
        $page     = is_string($asked) && ctype_digit($asked) && (int) $asked > 0 ? (int) $asked : 1;

        if ($page > $lastPage) {
            throw PageNotFoundException::forPageNotFound();
        }

        $rows = model(AnnouncementModel::class, false)->visible()
            ->orderBy('publish_at', 'DESC')->orderBy('id', 'DESC')
            ->findAll(self::PER_PAGE, ($page - 1) * self::PER_PAGE);
        $locale = Locales::current();
        $url    = static fn (int $n): string => site_url('pengumuman') . ($n > 1 ? '?halaman=' . $n : '');

        $title = lang('PengumumanPublik.title');

        return Inertia::render('Pengumuman/PublikPengumuman', PublicProps::with([
            'announcements' => array_map(static fn (array $row): array => [
                'slug'    => (string) $row['slug'],
                'title'   => AnnouncementModel::localized($row, 'title', $locale),
                'excerpt' => AnnouncementPresenter::excerpt(AnnouncementModel::localized($row, 'body', $locale)),
                'date'    => tanggal_indo((string) $row['publish_at']),
                'isoDate' => substr((string) $row['publish_at'], 0, 10),
                'kind'    => (string) $row['kind'],
                'url'     => site_url('pengumuman/' . $row['slug']),
            ], $rows),
            'pagination' => [
                'page'     => $page,
                'lastPage' => $lastPage,
                'total'    => $total,
                'previous' => $page > 1 ? $url($page - 1) : null,
                'next'     => $page < $lastPage ? $url($page + 1) : null,
            ],
            'academicYear' => AcademicYearModel::currentCode(),
            'links'        => self::links(),
        ]), lang: PublicProps::lang(['PengumumanPublik']), viewData: PublicProps::seo($title, lang('PengumumanPublik.description', [(string) setting('School.name')])), ssr: true);
    }

    public function show(string $slug): ResponseInterface
    {
        $row = model(AnnouncementModel::class, false)->findVisibleBySlug($slug);

        if ($row === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $locale = Locales::current();
        $title  = AnnouncementModel::localized($row, 'title', $locale);
        $body   = AnnouncementModel::localized($row, 'body', $locale);

        return Inertia::render('Pengumuman/PublikPengumumanDetail', PublicProps::with([
            'announcement' => [
                'slug'    => (string) $row['slug'],
                'title'   => $title,
                'html'    => AnnouncementPresenter::html($body),
                'date'    => tanggal_indo((string) $row['publish_at']),
                'isoDate' => substr((string) $row['publish_at'], 0, 10),
                'kind'    => (string) $row['kind'],
            ],
            'links' => self::links(),
        ]), lang: PublicProps::lang(['PengumumanPublik']), viewData: PublicProps::seo($title, AnnouncementPresenter::excerpt($body, 160)), ssr: true);
    }

    /**
     * @return array{home: string, list: string, checkStatus: string|null}
     */
    private static function links(): array
    {
        return [
            'home'        => site_url('/'),
            'list'        => site_url('pengumuman'),
            'checkStatus' => service('modules')->isEnabled('Pendaftaran') ? site_url('cek-status') : null,
        ];
    }
}
