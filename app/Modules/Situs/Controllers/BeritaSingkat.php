<?php

declare(strict_types=1);

namespace Modules\Situs\Controllers;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use App\Libraries\TranslationInput;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\I18n\Time;
use Modules\Situs\Libraries\AdminPage;
use Modules\Situs\Libraries\SiteLink;
use Modules\Situs\Models\SiteNewsModel;

/**
 * Admin screen for the news ticker under the public header ("Berita singkat"), the React page
 * `Situs/Admin/BeritaSingkat`: switch and speed (settings Situs.newsEnabled, Situs.newsInterval) and the
 * items (table site_news, audited model): add and edit in a dialog, (de)activate, delete and drag to order
 * (`urutkan`). Permission situs.kelola.
 */
class BeritaSingkat extends BaseController
{
    public const MIN_INTERVAL = 3;
    public const MAX_INTERVAL = 30;
    public const TEXT_MAX     = 160;
    public const URL_MAX      = 255;

    private SiteNewsModel $news;

    public function __construct()
    {
        $this->news = model(SiteNewsModel::class);
    }

    public function index(): ResponseInterface
    {
        return $this->page(null);
    }

    public function updateSettings(): RedirectResponse
    {
        $rules = [
            'interval' => [
                'label'  => lang('Situs.newsInterval'),
                'rules'  => 'required|integer|greater_than_equal_to[' . self::MIN_INTERVAL . ']|less_than_equal_to[' . self::MAX_INTERVAL . ']',
                'errors' => array_fill_keys(['required', 'integer', 'greater_than_equal_to', 'less_than_equal_to'], lang('Situs.newsIntervalError', [self::MIN_INTERVAL, self::MAX_INTERVAL])),
            ],
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $values = [
            'newsEnabled'  => $this->request->getPost('enabled') === '1',
            'newsInterval' => (int) $this->request->getPost('interval'),
        ];
        $old = [];
        $new = [];

        foreach ($values as $key => $value) {
            $current = setting('Situs.' . $key);

            if ((string) (is_bool($value) ? (int) $value : $value) !== (string) (is_bool($current) ? (int) $current : $current)) {
                $old[$key] = $current;
                $new[$key] = $value;
                setting('Situs.' . $key, $value);
            }
        }

        if ($new !== []) {
            service('audit')->log('settings_updated', 'settings', 'News', $old, $new, 'Pengaturan berita singkat diubah');
        }

        return redirect()->route('situs.berita.admin')->with('message', lang('Situs.newsSettingsSaved'));
    }

    /**
     * GET tambah: the list with the add dialog open.
     */
    public function new(): ResponseInterface
    {
        return $this->page('new');
    }

    public function create(): RedirectResponse
    {
        $data = $this->posted();

        if ($data === null) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data['sort_order'] = $this->news->nextSortOrder();
        $this->news->insert($data);

        return redirect()->route('situs.berita.admin')->with('message', lang('Situs.newsSaved'));
    }

    /**
     * GET <id>/ubah: the list with the item's edit dialog open.
     */
    public function edit(int $id): RedirectResponse|ResponseInterface
    {
        return $this->news->find($id) === null ? $this->notFound() : $this->page($id);
    }

    public function update(int $id): RedirectResponse
    {
        if ($this->news->find($id) === null) {
            return $this->notFound();
        }

        $data = $this->posted();

        if ($data === null) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->news->update($id, $data);

        return redirect()->route('situs.berita.admin')->with('message', lang('Situs.newsSaved'));
    }

    /**
     * POST urutkan: every item id in the new order, saved in one transaction (audited).
     */
    public function reorder(): RedirectResponse
    {
        $list  = $this->news->ordered();
        $byId  = array_column($list, null, 'id');
        $order = AdminPage::order($this->request->getPost('ids'), array_map('intval', array_keys($byId)));

        if ($order === null || $order === []) {
            return redirect()->route('situs.berita.admin')->with('error', lang('Situs.orderInvalid'));
        }

        $this->news->db->transException(true)->transStart();
        $this->news->normalise(array_map(static fn (int $id): array => $byId[$id], $order));
        $this->news->db->transComplete();

        return redirect()->route('situs.berita.admin')->with('message', lang('Situs.orderSaved'));
    }

    /**
     * Switches an item on (aktif = 1) or off (aktif = 0).
     */
    public function activate(int $id): RedirectResponse
    {
        $item = $this->news->find($id);

        if ($item === null) {
            return $this->notFound();
        }

        $on = $this->request->getPost('aktif') === '1';

        if ((bool) $item['is_active'] !== $on) {
            $this->news->update($id, ['is_active' => (int) $on]);
        }

        return redirect()->route('situs.berita.admin')->with('message', lang($on ? 'Situs.newsShown' : 'Situs.newsHidden'));
    }

    public function delete(int $id): RedirectResponse
    {
        if ($this->news->find($id) === null) {
            return $this->notFound();
        }

        $this->news->delete($id);
        $this->news->normalise();

        return redirect()->route('situs.berita.admin')->with('message', lang('Situs.newsDeleted'));
    }

    private function notFound(): RedirectResponse
    {
        return redirect()->route('situs.berita.admin')->with('error', lang('Situs.newsNotFound'));
    }

    /**
     * @param 'new'|int|null $editing item id whose dialog opens, 'new' for the add dialog
     */
    private function page(int|string|null $editing): ResponseInterface
    {
        $today = Time::today()->toDateString();
        $items = array_map(static function (array $item) use ($today): array {
            $id    = (int) $item['id'];
            $from  = (string) ($item['starts_on'] ?? '');
            $until = (string) ($item['ends_on'] ?? '');
            $dates = array_filter([
                $from !== '' ? lang('Situs.newsDateFrom', [tanggal_indo($from)]) : '',
                $until !== '' ? lang('Situs.newsDateUntil', [tanggal_indo($until)]) : '',
            ]);

            return [
                'id'     => $id,
                'text'   => (string) $item['text'],
                'url'    => (string) $item['url'],
                'active' => (bool) $item['is_active'],
                'state'  => match (true) {
                    ! (bool) $item['is_active']      => 'hidden',
                    $from !== '' && $from > $today   => 'scheduled',
                    $until !== '' && $until < $today => 'expired',
                    default                          => 'shown',
                },
                'dates'  => $dates === [] ? null : lang('Situs.newsDates', [implode(' ', $dates)]),
                'values' => [
                    'text'      => (string) $item['text'],
                    'url'       => (string) $item['url'],
                    'starts_on' => $from,
                    'ends_on'   => $until,
                    'is_active' => (bool) $item['is_active'],
                ] + AdminPage::translations($item, ['text']),
                'links' => [
                    'update' => url_to('situs.berita.ubah', $id),
                    'toggle' => url_to('situs.berita.aktifkan', $id),
                    'delete' => url_to('situs.berita.hapus', $id),
                ],
            ];
        }, $this->news->ordered());

        return Inertia::render('Situs/Admin/BeritaSingkat', [
            'title'       => lang('Situs.newsAdminTitle'),
            'description' => lang('Situs.newsAdminIntro'),
            'breadcrumbs' => AdminPage::breadcrumbs(lang('Situs.newsAdminTitle')),
            'settings'    => ['enabled' => (bool) setting('Situs.newsEnabled'), 'interval' => (string) (int) setting('Situs.newsInterval')],
            'items'       => $items,
            'showing'     => count(array_filter($items, static fn (array $item): bool => $item['state'] === 'shown')),
            'editing'     => $editing,
            'locales'     => AdminPage::locales(),
            'limits'      => ['intervalMin' => self::MIN_INTERVAL, 'intervalMax' => self::MAX_INTERVAL, 'text' => self::TEXT_MAX, 'url' => self::URL_MAX],
            'links'       => [
                'index'    => url_to('situs.berita.admin'),
                'settings' => url_to('situs.berita.pengaturan'),
                'create'   => url_to('situs.berita.tambah'),
                'order'    => url_to('situs.berita.urutkan'),
                'site'     => site_url('/'),
            ],
        ], lang: ['Situs', 'App']);
    }

    /**
     * Validated item data from the form, or null (errors in $this->validator).
     *
     * @return array<string, mixed>|null
     */
    private function posted(): ?array
    {
        $post = [
            'text'      => trim((string) preg_replace('/\s+/u', ' ', (string) $this->request->getPost('text'))),
            'url'       => trim((string) $this->request->getPost('url')),
            'starts_on' => trim((string) $this->request->getPost('starts_on')),
            'ends_on'   => trim((string) $this->request->getPost('ends_on')),
            'is_active' => (int) ($this->request->getPost('is_active') === '1'),
        ];

        $rules = [
            'text'      => ['label' => lang('Situs.newsFieldText'), 'rules' => 'required|max_length[' . self::TEXT_MAX . ']', 'errors' => ['required' => lang('Situs.newsTextRequired'), 'max_length' => lang('Situs.newsTextTooLong')]],
            'url'       => ['label' => lang('Situs.newsFieldUrl'), 'rules' => 'permit_empty|max_length[' . self::URL_MAX . ']', 'errors' => ['max_length' => lang('Situs.linkInvalid')]],
            'starts_on' => ['label' => lang('Situs.fieldStartsOn'), 'rules' => 'permit_empty|valid_date[Y-m-d]', 'errors' => ['valid_date' => lang('Situs.dateInvalid')]],
            'ends_on'   => ['label' => lang('Situs.fieldEndsOn'), 'rules' => 'permit_empty|valid_date[Y-m-d]', 'errors' => ['valid_date' => lang('Situs.dateInvalid')]],
        ];

        // Optional English/Arabic versions (D-109).
        [$translations, $translationRules] = TranslationInput::read($this->request, ['text' => ['max' => self::TEXT_MAX]]);
        $post += $translations;

        if (! $this->validateData($post, $rules + $translationRules)) {
            return null;
        }

        $url = SiteLink::normalise($post['url']);

        if ($url === null) {
            $this->validator->setError('url', lang('Situs.linkInvalid'));

            return null;
        }

        if ($post['starts_on'] !== '' && $post['ends_on'] !== '' && $post['ends_on'] < $post['starts_on']) {
            $this->validator->setError('ends_on', lang('Situs.dateOrder'));

            return null;
        }

        $post['url']       = $url;
        $post['starts_on'] = $post['starts_on'] === '' ? null : $post['starts_on'];
        $post['ends_on']   = $post['ends_on'] === '' ? null : $post['ends_on'];

        return $post;
    }
}
