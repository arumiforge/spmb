<?php

declare(strict_types=1);

namespace Modules\Panduan\Controllers;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use App\Libraries\Inertia\PublicProps;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Panduan\Libraries\GuideBuilder;

/**
 * Public guide pages (overhaul stage 7): only the guides without a Shield group (applicants and parents), as the
 * React pages `Panduan/Index` and `Panduan/Show`, rendered on the server (D-142), with an in-page search
 * (D-097). Staff guides moved into the dashboard (D-097); their old public addresses redirect there, where
 * signing in is required. Props: app/Modules/Panduan/Pages/panduan/types.ts.
 */
class Panduan extends BaseController
{
    /**
     * Guides of roles merged into Panitia or Admin Sekolah (D-063) => new slug.
     */
    public const MOVED = [
        'panitia-pendaftaran'  => 'panitia',
        'petugas-tes'          => 'panitia',
        'petugas-daftar-ulang' => 'panitia',
        'petugas-seragam'      => 'panitia',
        'kepala-sekolah'       => 'admin-sekolah',
    ];

    private GuideBuilder $guides;

    public function __construct()
    {
        $this->guides = new GuideBuilder(service('modules'), self::translatedRoles(require dirname(__DIR__) . '/Config/Roles.php'));
    }

    /**
     * Titles and descriptions of the public guides in the page's language (Panduan.roles.<slug>, D-109).
     *
     * @param array<string, array{title: string, description: string, group: string|null, icon: string}> $roles
     *
     * @return array<string, array{title: string, description: string, group: string|null, icon: string}>
     */
    private static function translatedRoles(array $roles): array
    {
        foreach ($roles as $slug => $role) {
            $text = lang('Panduan.roles.' . $slug);

            if ($role['group'] === null && is_array($text)) {
                $roles[$slug] = ['title' => (string) ($text['title'] ?? $role['title']), 'description' => (string) ($text['description'] ?? $role['description'])] + $role;
            }
        }

        return $roles;
    }

    public function index(): RedirectResponse|ResponseInterface
    {
        $public = $this->publicGuides();

        // One public guide (the usual case): open it straight away.
        if (count($public) === 1) {
            return redirect()->to(site_url('panduan/' . array_key_first($public)));
        }

        $guides = [];

        foreach ($public as $slug => $role) {
            $guides[] = ['slug' => $slug, 'title' => $role['title'], 'description' => $role['description'], 'url' => site_url('panduan/' . $slug)];
        }

        return Inertia::render('Panduan/Index', PublicProps::with([
            'guides' => $guides,
            'links'  => ['home' => site_url('/')],
        ]), lang: PublicProps::lang(['Panduan']), viewData: PublicProps::seo(lang('Panduan.title'), lang('Panduan.intro')), ssr: true);
    }

    public function show(string $slug): RedirectResponse|ResponseInterface
    {
        $asked = $slug;
        $slug  = self::MOVED[$slug] ?? $slug;
        $roles = $this->guides->roles();

        if (! isset($roles[$slug])) {
            throw PageNotFoundException::forPageNotFound();
        }

        if ($roles[$slug]['group'] !== null) {
            return redirect()->to(site_url('admin/panduan/' . $slug), 301);
        }

        if ($slug !== $asked) {
            return redirect()->to(site_url('panduan/' . $slug), 301);
        }

        $guide    = $this->guides->sections($slug);
        $title    = lang('Panduan.pageTitle', [$roles[$slug]['title']]);
        $others   = [];
        $whatsapp = (string) setting('School.whatsapp');

        foreach (array_diff_key($this->publicGuides(), [$slug => true]) as $otherSlug => $other) {
            $others[] = ['slug' => $otherSlug, 'title' => $other['title'], 'url' => site_url('panduan/' . $otherSlug)];
        }

        return Inertia::render('Panduan/Show', PublicProps::with([
            'guide' => [
                'slug'        => $slug,
                'title'       => $title,
                'description' => $roles[$slug]['description'],
                'intro'       => $guide['intro'],
                'sections'    => $guide['sections'],
            ],
            'others' => $others,
            'help'   => $whatsapp === '' ? null : ['whatsapp' => $whatsapp, 'url' => whatsapp_url($whatsapp)],
            'links'  => [
                'home'  => site_url('/'),
                'index' => count($this->publicGuides()) > 1 ? site_url('panduan') : null,
            ],
        ]), lang: PublicProps::lang(['Panduan']), viewData: PublicProps::seo($title, $roles[$slug]['description']), ssr: true);
    }

    /**
     * @return array<string, array{title: string, description: string, group: string|null, icon: string}>
     */
    private function publicGuides(): array
    {
        return array_filter($this->guides->roles(), static fn (array $role): bool => $role['group'] === null);
    }
}
