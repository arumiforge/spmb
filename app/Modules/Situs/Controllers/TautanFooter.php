<?php

declare(strict_types=1);

namespace Modules\Situs\Controllers;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use App\Libraries\TranslationInput;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Situs\Libraries\AdminPage;
use Modules\Situs\Libraries\FooterLinks;
use Modules\Situs\Libraries\SiteLink;

/**
 * Admin screen for the "Tautan" column of the public footer (FooterLinks, setting Situs.footerLinks), the
 * React page `Situs/Admin/TautanFooter`: add and edit in a dialog, show or hide, delete, back to the
 * default list and drag to order (`urutkan`). Links are addressed by their position (1-based).
 * Permission situs.kelola; every change is logged.
 */
class TautanFooter extends BaseController
{
    public const LABEL_MAX = 40;
    public const URL_MAX   = 255;

    public function index(): ResponseInterface
    {
        return $this->page(null);
    }

    /**
     * GET tambah: the list with the add dialog open (not while the list is full).
     */
    public function new(): RedirectResponse|ResponseInterface
    {
        if (count(FooterLinks::all()) >= FooterLinks::MAX) {
            return redirect()->route('situs.tautan.admin')->with('error', lang('Situs.linksFull', [FooterLinks::MAX]));
        }

        return $this->page('new');
    }

    public function create(): RedirectResponse
    {
        $links = FooterLinks::all();

        if (count($links) >= FooterLinks::MAX) {
            return redirect()->route('situs.tautan.admin')->with('error', lang('Situs.linksFull', [FooterLinks::MAX]));
        }

        $link = $this->posted();

        if ($link === null) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $links[] = $link;
        FooterLinks::save($links, 'Tautan bawah website ditambah');

        return redirect()->route('situs.tautan.admin')->with('message', lang('Situs.linkSaved'));
    }

    /**
     * GET <position>/ubah: the list with the link's edit dialog open.
     */
    public function edit(int $position): RedirectResponse|ResponseInterface
    {
        return isset(FooterLinks::all()[$position - 1]) ? $this->page($position) : $this->notFound();
    }

    public function update(int $position): RedirectResponse
    {
        $links = FooterLinks::all();

        if (! isset($links[$position - 1])) {
            return $this->notFound();
        }

        $link = $this->posted();

        if ($link === null) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        // Keeps the translation of a language that is switched off (its field is not on the form).
        $links[$position - 1] = array_merge($links[$position - 1], $link);
        FooterLinks::save($links, 'Tautan bawah website diubah');

        return redirect()->route('situs.tautan.admin')->with('message', lang('Situs.linkSaved'));
    }

    /**
     * POST urutkan: every position (1-based, as the page shows them) in the new order, saved at once.
     */
    public function reorder(): RedirectResponse
    {
        $links = FooterLinks::all();
        $order = AdminPage::order($this->request->getPost('ids'), range(1, max(count($links), 1)));

        if ($order === null || $links === []) {
            return redirect()->route('situs.tautan.admin')->with('error', lang('Situs.orderInvalid'));
        }

        FooterLinks::save(array_map(static fn (int $position): array => $links[$position - 1], $order), 'Urutan tautan bawah website diubah');

        return redirect()->route('situs.tautan.admin')->with('message', lang('Situs.orderSaved'));
    }

    /**
     * Shows (tampil = 1) or hides (tampil = 0) a link.
     */
    public function publish(int $position): RedirectResponse
    {
        $links = FooterLinks::all();

        if (! isset($links[$position - 1])) {
            return $this->notFound();
        }

        $show                           = $this->request->getPost('tampil') === '1';
        $links[$position - 1]['active'] = $show;
        FooterLinks::save($links, 'Tautan bawah website ' . ($show ? 'ditampilkan' : 'disembunyikan'));

        return redirect()->route('situs.tautan.admin')->with('message', lang($show ? 'Situs.linkShown' : 'Situs.linkHidden', [$links[$position - 1]['label']]));
    }

    public function delete(int $position): RedirectResponse
    {
        $links = FooterLinks::all();

        if (! isset($links[$position - 1])) {
            return $this->notFound();
        }

        array_splice($links, $position - 1, 1);
        FooterLinks::save($links, 'Tautan bawah website dihapus');

        return redirect()->route('situs.tautan.admin')->with('message', lang('Situs.linkDeleted'));
    }

    /**
     * Back to the default list (Cek Status, Tanya Jawab, Panduan).
     */
    public function reset(): RedirectResponse
    {
        FooterLinks::reset();

        return redirect()->route('situs.tautan.admin')->with('message', lang('Situs.linksReset'));
    }

    private function notFound(): RedirectResponse
    {
        return redirect()->route('situs.tautan.admin')->with('error', lang('Situs.linkNotFound'));
    }

    /**
     * @param 'new'|int|null $editing position whose dialog opens, 'new' for the add dialog
     */
    private function page(int|string|null $editing): ResponseInterface
    {
        $nav   = public_nav();
        $all   = FooterLinks::all();
        $links = [];

        foreach ($all as $index => $link) {
            $position = $index + 1;
            $links[]  = [
                'id'        => $position,
                'label'     => $link['label'],
                'url'       => $link['url'],
                'active'    => $link['active'],
                'available' => FooterLinks::available($link['url'], $nav),
                'values'    => ['label' => $link['label'], 'url' => $link['url'], 'active' => $link['active']] + AdminPage::translations($link, ['label']),
                'links'     => [
                    'update'  => url_to('situs.tautan.ubah', $position),
                    'publish' => url_to('situs.tautan.tampilkan', $position),
                    'delete'  => url_to('situs.tautan.hapus', $position),
                ],
            ];
        }

        return Inertia::render('Situs/Admin/TautanFooter', [
            'title'       => lang('Situs.linksAdminTitle'),
            'description' => lang('Situs.linksAdminIntro'),
            'breadcrumbs' => AdminPage::breadcrumbs(lang('Situs.linksAdminTitle')),
            'items'       => $links,
            'custom'      => FooterLinks::isCustom(),
            'full'        => count($all) >= FooterLinks::MAX,
            'max'         => FooterLinks::MAX,
            'editing'     => $editing,
            'locales'     => AdminPage::locales(),
            'limits'      => ['label' => self::LABEL_MAX, 'url' => self::URL_MAX],
            'links'       => [
                'index'  => url_to('situs.tautan.admin'),
                'create' => url_to('situs.tautan.tambah'),
                'order'  => url_to('situs.tautan.urutkan'),
                'reset'  => url_to('situs.tautan.kembalikan'),
            ],
        ], lang: ['Situs', 'App']);
    }

    /**
     * Validated link from the form, or null (errors in $this->validator).
     *
     * @return array{label: string, url: string, active: bool}|null
     */
    private function posted(): ?array
    {
        $post = [
            'label'  => trim((string) preg_replace('/\s+/u', ' ', (string) $this->request->getPost('label'))),
            'url'    => trim((string) $this->request->getPost('url')),
            'active' => $this->request->getPost('active') === '1',
        ];

        $rules = [
            'label' => ['label' => lang('Situs.linkFieldLabel'), 'rules' => 'required|max_length[' . self::LABEL_MAX . ']', 'errors' => ['required' => lang('Situs.linkLabelRequired'), 'max_length' => lang('Situs.linkLabelTooLong')]],
            'url'   => ['label' => lang('Situs.linkFieldUrl'), 'rules' => 'required|max_length[' . self::URL_MAX . ']', 'errors' => ['required' => lang('Situs.linkUrlRequired'), 'max_length' => lang('Situs.linkInvalid')]],
        ];

        // Optional English/Arabic versions of the link text (D-109).
        [$translations, $translationRules] = TranslationInput::read($this->request, ['label' => ['max' => self::LABEL_MAX]], false);
        $post += $translations;

        if (! $this->validateData($post, $rules + $translationRules)) {
            return null;
        }

        $url = SiteLink::normalise($post['url']);

        if ($url === null || $url === '') {
            $this->validator->setError('url', lang('Situs.linkInvalid'));

            return null;
        }

        $post['url'] = $url;

        return $post;
    }
}
