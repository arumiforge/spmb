<?php

declare(strict_types=1);

namespace Modules\Panduan\Controllers;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Panduan\Libraries\GuideBuilder;

/**
 * Staff guides inside the dashboard (D-097), as the React pages `Panduan/Admin/Index` and `Panduan/Admin/Show`.
 * Everyone signed in reads the guides of their own roles; Super Admin (Arumi Studios, who supports every role)
 * may read all of them. The list names every staff guide, the ones of other roles without a link, and searches
 * the text of the guides the user may read. Props: app/Modules/Panduan/Pages/Admin/types.ts.
 */
class PanduanPetugas extends BaseController
{
    private GuideBuilder $guides;

    public function __construct()
    {
        $this->guides = new GuideBuilder(service('modules'), require dirname(__DIR__) . '/Config/Roles.php');
    }

    public function index(): ResponseInterface
    {
        $readable = $this->allowed();
        $guides   = [];
        $locked   = [];
        $public   = [];

        foreach ($readable as $slug => $role) {
            $guide    = $this->guides->sections($slug);
            $guides[] = [
                'slug'        => $slug,
                'title'       => lang('Panduan.pageTitle', [$role['title']]),
                'description' => $role['description'],
                'icon'        => $role['hugeicon'],
                'url'         => url_to('panduan.petugas.peran', $slug),
                'mine'        => $this->isMine($role),
                'sections'    => array_map(static fn (array $section): array => [
                    'id'    => $section['id'],
                    'title' => $section['title'],
                    'text'  => self::plain($section['html']),
                ], $guide['sections']),
            ];
        }

        foreach ($this->guides->roles() as $slug => $role) {
            if ($role['group'] === null) {
                $public[] = ['slug' => $slug, 'title' => lang('Panduan.pageTitle', [$role['title']]), 'description' => $role['description'], 'icon' => $role['hugeicon'], 'url' => url_to('panduan.peran', $slug)];
            } elseif (! isset($readable[$slug])) {
                $locked[] = ['slug' => $slug, 'title' => lang('Panduan.pageTitle', [$role['title']]), 'description' => $role['description'], 'icon' => $role['hugeicon']];
            }
        }

        return Inertia::render('Panduan/Admin/Index', [
            'title'       => lang('Panduan.title'),
            'description' => lang('Panduan.staffIntro'),
            'breadcrumbs' => [['label' => lang('App.dashboard'), 'url' => site_url('admin')], ['label' => lang('Panduan.title')]],
            'guides'      => $guides,
            'locked'      => $locked,
            'public'      => $public,
        ], lang: ['Panduan', 'App']);
    }

    public function show(string $slug): RedirectResponse|ResponseInterface
    {
        $asked = $slug;
        $slug  = Panduan::MOVED[$slug] ?? $slug;
        $roles = $this->guides->roles();

        if (isset($roles[$slug]) && $roles[$slug]['group'] === null) {
            return redirect()->to(site_url('panduan/' . $slug));
        }

        $mine = $this->allowed();

        if (! isset($mine[$slug])) {
            throw PageNotFoundException::forPageNotFound();
        }

        if ($slug !== $asked) {
            return redirect()->to(site_url('admin/panduan/' . $slug), 301);
        }

        $guide  = $this->guides->sections($slug);
        $others = [];

        foreach (array_diff_key($mine, [$slug => true]) as $otherSlug => $other) {
            $others[] = ['slug' => $otherSlug, 'title' => lang('Panduan.pageTitle', [$other['title']]), 'url' => url_to('panduan.petugas.peran', $otherSlug)];
        }

        return Inertia::render('Panduan/Admin/Show', [
            'title'       => lang('Panduan.pageTitle', [$roles[$slug]['title']]),
            'description' => $roles[$slug]['description'],
            'breadcrumbs' => [
                ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
                ['label' => lang('Panduan.title'), 'url' => url_to('panduan.petugas')],
                ['label' => $roles[$slug]['title']],
            ],
            'guide' => [
                'slug'     => $slug,
                'intro'    => $guide['intro'],
                'sections' => $guide['sections'],
            ],
            'others' => $others,
            'links'  => ['index' => url_to('panduan.petugas')],
        ], lang: ['Panduan', 'App']);
    }

    /**
     * Staff guides this user may read: the guides of their own roles first, then (Super Admin) the others, each
     * part in the order of Config/Roles.php.
     *
     * @return array<string, array{title: string, description: string, group: string|null, hugeicon: string}>
     */
    private function allowed(): array
    {
        $staff = array_filter($this->guides->roles(), static fn (array $role): bool => $role['group'] !== null);
        $mine  = array_filter($staff, fn (array $role): bool => $this->isMine($role));

        return auth()->user()->inGroup('superadmin') ? $mine + $staff : $mine;
    }

    /**
     * The user's own guides: by role, or by one of the guide's permissions (Pewawancara: per-user wawancara.*).
     *
     * @param array{group: string|null, permissions?: list<string>} $role
     */
    private function isMine(array $role): bool
    {
        if ($role['group'] === null) {
            return false;
        }

        $user = auth()->user();

        return $user->inGroup($role['group'])
            || array_filter($role['permissions'] ?? [], static fn (string $permission): bool => $user->can($permission)) !== [];
    }

    /**
     * Visible text of a guide section, for the search on the guide list.
     */
    private static function plain(string $html): string
    {
        $spaced = (string) preg_replace('#<(/?(?:p|li|h[1-6]|tr|td|th|br|blockquote|pre)\b)#i', ' <$1', $html);
        $text   = html_entity_decode(strip_tags($spaced), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }
}
