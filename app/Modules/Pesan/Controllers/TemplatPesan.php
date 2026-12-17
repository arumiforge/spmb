<?php

declare(strict_types=1);

namespace Modules\Pesan\Controllers;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Pesan\Libraries\Placeholders;
use Modules\Pesan\Models\NotificationTemplateModel;
use Modules\Pesan\Services\TemplateService;
use Throwable;

/**
 * Pengaturan → Templat Pesan (permission pesan.atur: Admin Sekolah and Super Admin, D-158). React pages
 * `Pesan/TemplatPesan` (list with on/off, edit, delete) and `Pesan/TemplatPesanForm` (name, body with the
 * placeholder picker and a live preview, automatic event, on/off). The server refuses placeholders outside
 * Placeholders::KEYS (D-126) and keeps one active template per automatic event.
 *
 * Input: name, body, event ('' | registration_received | result_published), is_active ('1' or '0').
 */
class TemplatPesan extends BaseController
{
    private NotificationTemplateModel $templates;

    public function __construct()
    {
        $this->templates = model(NotificationTemplateModel::class, false);
    }

    public function index(): ResponseInterface
    {
        $rows = [];

        foreach ($this->templates->orderBy('event IS NULL', 'ASC', false)->orderBy('event')->orderBy('name')->findAll() as $row) {
            $id     = (int) $row['id'];
            $event  = $row['event'] === null ? null : (string) $row['event'];
            $rows[] = [
                'id'         => $id,
                'code'       => (string) $row['code'],
                'name'       => (string) $row['name'],
                'event'      => $event,
                'eventLabel' => $event === null ? null : (NotificationTemplateModel::EVENTS[$event] ?? $event),
                'active'     => (int) $row['is_active'] === 1,
                'preview'    => self::preview((string) $row['body']),
                'links'      => [
                    'edit'   => url_to('pesan.templat.ubah', $id),
                    'toggle' => url_to('pesan.templat.aktifkan', $id),
                    'delete' => url_to('pesan.templat.hapus', $id),
                ],
            ];
        }

        return Inertia::render('Pesan/TemplatPesan', [
            'title'       => lang('PesanPengaturan.templates.title'),
            'description' => lang('PesanPengaturan.templates.intro', ['{nama}']),
            'breadcrumbs' => self::breadcrumbs(),
            'templates'   => $rows,
            'links'       => ['create' => url_to('pesan.templat.tambah')],
        ], lang: ['PesanPengaturan', 'App']);
    }

    public function new(): ResponseInterface
    {
        return $this->form(null);
    }

    public function create(): RedirectResponse
    {
        $service         = new TemplateService($this->templates);
        [$data, $errors] = $service->check($this->input());

        if ($errors !== []) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        [, $off] = $service->create($data);

        return $this->toList(lang('PesanPengaturan.templates.created', [$data['name']]), $off);
    }

    public function edit(int $id): RedirectResponse|ResponseInterface
    {
        $row = $this->templates->find($id);

        return $row === null ? $this->notFound() : $this->form($row);
    }

    public function update(int $id): RedirectResponse
    {
        $row = $this->templates->find($id);

        if ($row === null) {
            return $this->notFound();
        }

        $service         = new TemplateService($this->templates);
        [$data, $errors] = $service->check($this->input());

        if ($errors !== []) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        [$changed, $off] = $service->update($row, $data);

        return $this->toList(lang($changed ? 'PesanPengaturan.templates.saved' : 'PesanPengaturan.templates.unchanged', [$data['name']]), $off);
    }

    /**
     * Switches a template on (`aktif` = 1, other active template of the same event goes off) or off.
     */
    public function toggle(int $id): RedirectResponse
    {
        $row = $this->templates->find($id);

        if ($row === null) {
            return $this->notFound();
        }

        $active = $this->request->getPost('aktif') === '1';

        // A template saved before the placeholder rules (old data) cannot be switched on until it is fixed.
        if ($active && ($unknown = Placeholders::unknown((string) $row['body'])) !== []) {
            return redirect()->route('pesan.templat')->with('error', TemplateService::unknownMessage($unknown));
        }

        [, $off] = (new TemplateService($this->templates))->update($row, ['is_active' => (int) $active]);

        return $this->toList(lang($active ? 'PesanPengaturan.templates.turnedOn' : 'PesanPengaturan.templates.turnedOff', [(string) $row['name']]), $off);
    }

    public function delete(int $id): RedirectResponse
    {
        $row = $this->templates->find($id);

        if ($row === null) {
            return $this->notFound();
        }

        (new TemplateService($this->templates))->delete($row);

        return redirect()->route('pesan.templat')->with('message', lang('PesanPengaturan.templates.deleted', [(string) $row['name']]));
    }

    /**
     * @param array<string, mixed>|null $row
     */
    private function form(?array $row): ResponseInterface
    {
        $isNew  = $row === null;
        $title  = lang($isNew ? 'PesanPengaturan.templates.addTitle' : 'PesanPengaturan.templates.editTitle');
        $events = [];

        foreach (NotificationTemplateModel::EVENTS as $value => $label) {
            $events[] = ['value' => $value, 'label' => $label];
        }

        $placeholders = [];
        $examples     = self::examples();

        foreach (Placeholders::KEYS as $key => $label) {
            $placeholders[] = ['key' => $key, 'label' => $label, 'example' => $examples[$key] ?? ''];
        }

        $active = (new TemplateService($this->templates))->activeByEvent();

        if (! $isNew) {
            $active = array_filter($active, static fn (array $item): bool => $item['id'] !== (int) $row['id']);
        }

        return Inertia::render('Pesan/TemplatPesanForm', [
            'title'       => $title,
            'description' => lang('PesanPengaturan.templates.intro', ['{nama}']),
            'breadcrumbs' => self::breadcrumbs([['label' => lang('PesanPengaturan.templates.title'), 'url' => url_to('pesan.templat')], ['label' => $isNew ? lang('PesanPengaturan.templates.add') : (string) $row['name']]]),
            'isNew'       => $isNew,
            'code'        => $isNew ? null : (string) $row['code'],
            'values'      => [
                'name'      => $isNew ? '' : (string) $row['name'],
                'body'      => $isNew ? '' : (string) $row['body'],
                'event'     => $isNew ? '' : (string) ($row['event'] ?? ''),
                'is_active' => $isNew ? true : (int) $row['is_active'] === 1,
            ],
            'events'        => $events,
            'activeByEvent' => (object) $active,
            'placeholders'  => $placeholders,
            'limits'        => ['name' => TemplateService::NAME_MAX, 'body' => NotificationTemplateModel::BODY_MAX],
            'links'         => [
                'action' => $isNew ? url_to('pesan.templat.tambah') : url_to('pesan.templat.ubah', (int) $row['id']),
                'back'   => url_to('pesan.templat'),
            ],
        ], lang: ['PesanPengaturan', 'App']);
    }

    /**
     * Made-up example values for the preview; the school name, year and status page are real.
     *
     * @return array<string, string>
     */
    private static function examples(): array
    {
        $examples = (array) lang('PesanPengaturan.examples');

        try {
            $year = AcademicYearModel::currentCode();
        } catch (Throwable) {
            $year = '';
        }

        try {
            $link = url_to('cek-status');
        } catch (Throwable) {
            $link = site_url('cek-status');
        }

        return array_map('strval', $examples + [
            'sekolah'      => (string) setting('School.name'),
            'tahun_ajaran' => $year === '' ? '2027/2028' : $year,
            'tautan_cek'   => $link,
        ]);
    }

    /**
     * @param list<array{label: string, url?: string}> $tail
     *
     * @return list<array{label: string, url?: string}>
     */
    private static function breadcrumbs(array $tail = []): array
    {
        $head = [
            ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
            ['label' => 'Pengaturan'],
        ];

        return $tail === [] ? [...$head, ['label' => lang('PesanPengaturan.templates.title')]] : [...$head, ...$tail];
    }

    private static function preview(string $body): string
    {
        $flat = trim((string) preg_replace('/\s+/u', ' ', $body));

        return mb_strlen($flat) > 140 ? rtrim(mb_substr($flat, 0, 139)) . '…' : $flat;
    }

    /**
     * @return array<string, mixed>
     */
    private function input(): array
    {
        return [
            'name'      => $this->request->getPost('name'),
            'body'      => $this->request->getPost('body'),
            'event'     => $this->request->getPost('event'),
            'is_active' => $this->request->getPost('is_active'),
        ];
    }

    /**
     * @param list<string> $off names of templates switched off
     */
    private function toList(string $message, array $off): RedirectResponse
    {
        foreach ($off as $name) {
            $message .= ' ' . lang('PesanPengaturan.templates.switchedOff', [$name]);
        }

        return redirect()->route('pesan.templat')->with('message', $message);
    }

    private function notFound(): RedirectResponse
    {
        return redirect()->route('pesan.templat')->with('error', lang('PesanPengaturan.templates.notFound'));
    }
}
