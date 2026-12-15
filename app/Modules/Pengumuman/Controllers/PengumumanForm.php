<?php

declare(strict_types=1);

namespace Modules\Pengumuman\Controllers;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use App\Libraries\TranslationInput;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Pendaftaran\Models\RegistrationWaveModel;
use Modules\Pengumuman\Models\AnnouncementModel;
use Modules\Pengumuman\Services\AnnouncementPresenter;
use Modules\Pengumuman\Services\AnnouncementService;
use Modules\Situs\Libraries\AdminPage;

/**
 * Write and edit an announcement (overhaul stage 13, D-124, D-156), permission pengumuman.kelola, React page
 * `Pengumuman/PengumumanForm`: kind (general or result), optional wave of the year, title and body in Indonesian
 * (required), English and Arabic (optional, only the switched-on languages, D-109) and a proposed publish time.
 * A new announcement is a draft of the year asked for (`?tahun=`, default the current one); its slug comes from
 * the title. Saving changes to an approved or published announcement sends it back to draft (the page says so).
 * A result announcement holds only its texts here: its audience and results are set on Hasil Seleksi.
 */
class PengumumanForm extends BaseController
{
    public function new(): ResponseInterface
    {
        $years = model(AcademicYearModel::class, false)->newestFirst();
        $year  = Pengumuman::chosenYear($years, $this->request->getGet('tahun'));

        return $this->page($year, null);
    }

    public function create(): RedirectResponse
    {
        $years = model(AcademicYearModel::class, false)->newestFirst();
        $year  = Pengumuman::chosenYear($years, $this->request->getPost('academic_year_id'));
        $data  = $this->posted((int) $year['id']);

        if ($data === null) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $id = (new AnnouncementService())->create((int) $year['id'], $data, auth()->id() === null ? null : (int) auth()->id());

        return redirect()->to(url_to('pengumuman.lihat', $id))->with('message', lang('Pengumuman.created', [$data['title']]));
    }

    public function edit(int $id): ResponseInterface
    {
        $row  = Pengumuman::findOrFail($id);
        $year = model(AcademicYearModel::class, false)->find((int) $row['academic_year_id']) ?? ['id' => $row['academic_year_id'], 'code' => ''];

        return $this->page($year, $row);
    }

    public function update(int $id): RedirectResponse
    {
        $row  = Pengumuman::findOrFail($id);
        $data = $this->posted((int) $row['academic_year_id']);

        if ($data === null) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $result = (new AnnouncementService())->update($id, $data);
        $key    = match ($result) {
            'returned' => 'Pengumuman.savedReturned',
            'saved'    => 'Pengumuman.saved',
            default    => 'Pengumuman.unchanged',
        };

        return redirect()->to(url_to('pengumuman.lihat', $id))->with('message', lang($key, [$data['title']]));
    }

    /**
     * @param array<string, mixed>      $year
     * @param array<string, mixed>|null $row  null for a new announcement
     */
    private function page(array $year, ?array $row): ResponseInterface
    {
        $waves  = model(RegistrationWaveModel::class, false)->forYear((int) $year['id']);
        $state  = $row === null ? AnnouncementPresenter::DRAFT : AnnouncementPresenter::state($row);
        $title  = $row === null ? lang('Pengumuman.newTitle') : lang('Pengumuman.editTitle');
        $fields = ['title', 'body'];

        $crumbs = Pengumuman::breadcrumbs(true);

        if ($row !== null) {
            $crumbs[] = ['label' => (string) $row['title'], 'url' => url_to('pengumuman.lihat', (int) $row['id'])];
        }
        $crumbs[] = ['label' => $title];

        return Inertia::render('Pengumuman/PengumumanForm', [
            'title'       => $title,
            'description' => lang('Pengumuman.formIntro', [(string) $year['code']]),
            'breadcrumbs' => $crumbs,
            'year'        => ['id' => (int) $year['id'], 'code' => (string) $year['code']],
            'editing'     => $row === null ? null : ['id' => (int) $row['id'], 'state' => $state, 'slug' => (string) $row['slug']],
            'values'      => [
                'academic_year_id' => (string) $year['id'],
                'kind'             => (string) ($row['kind'] ?? AnnouncementModel::GENERAL),
                'wave_id'          => $row === null || $row['wave_id'] === null ? '' : (string) $row['wave_id'],
                'title'            => (string) ($row['title'] ?? ''),
                'body'             => (string) ($row['body'] ?? ''),
                'publish_at'       => AnnouncementPresenter::toInput($row['publish_at'] ?? null),
            ] + AdminPage::translations($row, $fields),
            'waves'    => array_map(static fn (array $w): array => ['value' => (string) $w['id'], 'label' => (string) $w['name']], $waves),
            'locales'  => AdminPage::locales(),
            'timezone' => (string) setting('School.timezoneLabel'),
            'limits'   => ['title' => AnnouncementModel::TITLE_MAX, 'body' => AnnouncementService::BODY_MAX],
            'links'    => [
                'action'       => $row === null ? url_to('pengumuman.tambah') : url_to('pengumuman.ubah', (int) $row['id']),
                'cancel'       => $row === null ? url_to('pengumuman.admin') . '?tahun=' . (int) $year['id'] : url_to('pengumuman.lihat', (int) $row['id']),
                'hasilSeleksi' => site_url('admin/hasil-seleksi'),
            ],
        ], lang: ['Pengumuman', 'Status', 'App']);
    }

    /**
     * Checked form values (AnnouncementService::FIELDS), or null with the errors in $this->validator.
     *
     * @return array<string, mixed>|null
     */
    private function posted(int $yearId): ?array
    {
        $publishAt = trim((string) $this->request->getPost('publish_at'));
        $waveId    = trim((string) $this->request->getPost('wave_id'));
        $waveIds   = array_map(static fn (array $w): string => (string) $w['id'], model(RegistrationWaveModel::class, false)->forYear($yearId));

        $post = [
            'kind'       => (string) $this->request->getPost('kind'),
            'wave_id'    => $waveId,
            'title'      => trim((string) preg_replace('/\s+/u', ' ', (string) $this->request->getPost('title'))),
            'body'       => trim(str_replace("\r\n", "\n", (string) $this->request->getPost('body'))),
            'publish_at' => $publishAt,
        ];

        $titleMax = AnnouncementModel::TITLE_MAX;
        $bodyMax  = AnnouncementService::BODY_MAX;
        $rules    = [
            'kind'  => ['rules' => 'required|in_list[' . implode(',', AnnouncementModel::KINDS) . ']', 'errors' => ['required' => lang('Pengumuman.kindInvalid'), 'in_list' => lang('Pengumuman.kindInvalid')]],
            'title' => ['rules' => 'required|max_length[' . $titleMax . ']', 'errors' => ['required' => lang('Pengumuman.titleRequired'), 'max_length' => lang('Pengumuman.titleTooLong', [$titleMax])]],
            'body'  => ['rules' => 'required|max_length[' . $bodyMax . ']', 'errors' => ['required' => lang('Pengumuman.bodyRequired'), 'max_length' => lang('Pengumuman.bodyTooLong', [number_format($bodyMax, 0, ',', '.')])]],
        ];

        [$translations, $translationRules] = TranslationInput::read($this->request, [
            'title' => ['max' => $titleMax],
            'body'  => ['max' => $bodyMax, 'multiline' => true],
        ]);
        $post += $translations;

        $valid = $this->validateData($post, $rules + $translationRules);

        if ($waveId !== '' && ! in_array($waveId, $waveIds, true)) {
            $this->validator->setError('wave_id', lang('Pengumuman.waveInvalid'));
            $valid = false;
        }

        $publishValue = $publishAt === '' ? null : AnnouncementPresenter::fromInput($publishAt);

        if ($publishAt !== '' && $publishValue === null) {
            $this->validator->setError('publish_at', lang('Pengumuman.publishAtInvalid'));
            $valid = false;
        }

        if (! $valid) {
            return null;
        }

        $post['wave_id']    = $waveId === '' ? null : (int) $waveId;
        $post['publish_at'] = $publishValue;

        return $post;
    }
}
