<?php

declare(strict_types=1);

namespace Modules\Pengumuman\Controllers;

use App\Controllers\BaseController;
use App\Libraries\DataTable\TableParams;
use App\Libraries\Inertia\Inertia;
use App\Libraries\Locales;
use App\Models\UserModel;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use DomainException;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Pendaftaran\Models\RegistrationWaveModel;
use Modules\Pengumuman\Models\AnnouncementModel;
use Modules\Pengumuman\Services\AnnouncementPresenter;
use Modules\Pengumuman\Services\AnnouncementService;

/**
 * Pengumuman (overhaul stage 13, D-124, D-156), permission pengumuman.kelola, React pages `Pengumuman/Pengumuman`
 * (list) and `Pengumuman/PengumumanDetail` (preview with the workflow buttons). The list shows one academic year
 * (`?tahun=<id>`, default the current one) with filters for the state (draf / terjadwal / tayang, worked out from
 * status and publish time at query time), kind and wave, and a search on the title. Only drafts can be deleted
 * (soft delete). Writing and editing is PengumumanForm; approval is PengumumanPersetujuan.
 */
class Pengumuman extends BaseController
{
    /**
     * Values of the `status` filter.
     */
    public const STATE_FILTER = ['draf' => AnnouncementPresenter::DRAFT, 'terjadwal' => AnnouncementPresenter::SCHEDULED, 'tayang' => AnnouncementPresenter::LIVE];

    /**
     * Values of the `jenis` filter.
     */
    public const KIND_FILTER = ['umum' => AnnouncementModel::GENERAL, 'hasil' => AnnouncementModel::RESULT];

    public function index(): ResponseInterface
    {
        $years  = model(AcademicYearModel::class, false)->newestFirst();
        $year   = self::chosenYear($years, $this->request->getGet('tahun'));
        $waves  = model(RegistrationWaveModel::class, false)->forYear((int) $year['id']);
        $now    = AnnouncementPresenter::now();
        $waveBy = array_column($waves, null, 'id');

        $table = TableParams::make()
            ->sortable([
                'judul'  => 'a.title',
                'terbit' => 'a.publish_at',
                'diubah' => 'a.updated_at',
            ], default: '-diubah')
            ->searchable(['a.title'])
            ->filter('status', static function (BaseBuilder $query, string $state) use ($now): void {
                self::whereState($query, $state, $now);
            }, self::STATE_FILTER)
            ->filter('jenis', 'a.kind', self::KIND_FILTER)
            ->filter('gelombang', 'a.wave_id', ['tanpa' => null] + array_combine(array_map('strval', array_keys($waveBy)), array_map('intval', array_keys($waveBy))))
            ->tiebreaker('a.id')
            ->fromRequest($this->request);

        $canApprove = auth()->user()?->can('pengumuman.setujui') === true;

        return Inertia::render('Pengumuman/Pengumuman', [
            'title'         => lang('Pengumuman.title'),
            'description'   => lang('Pengumuman.subtitle'),
            'breadcrumbs'   => self::breadcrumbs(),
            'year'          => ['id' => (int) $year['id'], 'code' => (string) $year['code']],
            'years'         => array_map(static fn (array $y): array => ['id' => (int) $y['id'], 'code' => (string) $y['code'], 'current' => (bool) $y['is_current']], $years),
            'announcements' => static fn (): array => $table->paginate(
                db_connect()->table('announcements a')
                    ->select('a.*')
                    ->where('a.academic_year_id', (int) $year['id'])
                    ->where('a.deleted_at', null),
                static fn (array $row): array => self::row($row, $waveBy, $now),
            ),
            'options' => [
                'waves' => [
                    ['value' => 'tanpa', 'label' => lang('Pengumuman.noWave')],
                    ...array_map(static fn (array $w): array => ['value' => (string) $w['id'], 'label' => (string) $w['name']], $waves),
                ],
            ],
            'canApprove' => $canApprove,
            'links'      => [
                'index'  => url_to('pengumuman.admin'),
                'create' => url_to('pengumuman.tambah') . '?tahun=' . (int) $year['id'],
            ],
        ], lang: ['Pengumuman', 'Status', 'App']);
    }

    /**
     * Preview of one announcement in every switched-on language, its details and the buttons its state allows.
     */
    public function show(int $id): ResponseInterface
    {
        $row     = self::findOrFail($id);
        $now     = AnnouncementPresenter::now();
        $state   = AnnouncementPresenter::state($row, $now);
        $user    = auth()->user();
        $approve = $user?->can('pengumuman.setujui') === true;
        $wave    = $row['wave_id'] === null ? null : model(RegistrationWaveModel::class, false)->withDeleted()->find((int) $row['wave_id']);
        $year    = model(AcademicYearModel::class, false)->find((int) $row['academic_year_id']);
        $title   = (string) $row['title'];

        $versions = [];

        foreach (Locales::enabled() as $locale) {
            $translated = $locale === Locales::DEFAULT || trim((string) ($row['title_' . $locale] ?? '')) !== '' || trim((string) ($row['body_' . $locale] ?? '')) !== '';
            $versions[] = [
                'locale'     => $locale,
                'label'      => lang('Pengumuman.languageNames.' . $locale),
                'dir'        => Locales::direction($locale),
                'translated' => $translated,
                'title'      => AnnouncementModel::localized($row, 'title', $locale),
                'html'       => AnnouncementPresenter::html(AnnouncementModel::localized($row, 'body', $locale)),
            ];
        }

        $suggested = (string) ($row['publish_at'] ?? '');

        return Inertia::render('Pengumuman/PengumumanDetail', [
            'title'        => $title,
            'description'  => lang('Pengumuman.kind.' . $row['kind']) . ($year === null ? '' : ' · ' . lang('Pengumuman.year') . ' ' . $year['code']),
            'breadcrumbs'  => [...self::breadcrumbs(true), ['label' => $title]],
            'announcement' => [
                'id'           => $id,
                'title'        => $title,
                'kind'         => (string) $row['kind'],
                'wave'         => $wave === null ? null : (string) $wave['name'],
                'state'        => $state,
                'statusCode'   => AnnouncementPresenter::STATUS_CODE[$state],
                'publishLabel' => AnnouncementPresenter::publishLabel($row, $now),
                'publishWhen'  => $suggested === '' ? null : tanggal_indo($suggested, true),
                'slug'         => (string) $row['slug'],
                'writer'       => self::userLine($row['created_by'] === null ? null : (int) $row['created_by'], $row['created_at']),
                'approver'     => $state === AnnouncementPresenter::DRAFT ? null : self::userLine($row['approved_by'] === null ? null : (int) $row['approved_by'], $row['approved_at']),
                'updated'      => $row['updated_at'] === null ? null : tanggal_indo((string) $row['updated_at'], true),
                'versions'     => $versions,
            ],
            // The approval dialog starts from the proposed time when it is still ahead, else now.
            'approveAt'  => AnnouncementPresenter::toInput($suggested !== '' && $suggested > $now ? $suggested : $now),
            'timezone'   => (string) setting('School.timezoneLabel'),
            'limits'     => ['reasonMin' => AnnouncementService::REASON_MIN, 'reasonMax' => AnnouncementService::REASON_MAX],
            'canApprove' => $approve,
            'links'      => [
                'back'         => url_to('pengumuman.admin') . '?tahun=' . (int) $row['academic_year_id'],
                'edit'         => url_to('pengumuman.ubah', $id),
                'delete'       => $state === AnnouncementPresenter::DRAFT ? url_to('pengumuman.hapus', $id) : null,
                'approve'      => $approve && $state === AnnouncementPresenter::DRAFT ? url_to('pengumuman.setujui', $id) : null,
                'return'       => $approve && $state !== AnnouncementPresenter::DRAFT ? url_to('pengumuman.kembalikan', $id) : null,
                'publish'      => $approve && $row['status'] !== AnnouncementModel::PUBLISHED ? url_to('pengumuman.terbitkan', $id) : null,
                'public'       => $state === AnnouncementPresenter::LIVE ? site_url('pengumuman/' . $row['slug']) : null,
                'hasilSeleksi' => $row['kind'] === AnnouncementModel::RESULT ? site_url('admin/hasil-seleksi') : null,
            ],
        ], lang: ['Pengumuman', 'Status', 'App']);
    }

    /**
     * POST hapus: soft-deletes a draft.
     */
    public function delete(int $id): RedirectResponse
    {
        $row = self::findOrFail($id);

        try {
            (new AnnouncementService())->delete($id);
        } catch (DomainException $e) {
            return redirect()->to(url_to('pengumuman.lihat', $id))->with('error', $e->getMessage());
        }

        return redirect()->to(url_to('pengumuman.admin') . '?tahun=' . (int) $row['academic_year_id'])
            ->with('message', lang('Pengumuman.deleted', [(string) $row['title']]));
    }

    /**
     * @return list<array{label: string, url?: string}>
     */
    public static function breadcrumbs(bool $linkSelf = false): array
    {
        return [
            ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
            $linkSelf ? ['label' => lang('Pengumuman.title'), 'url' => url_to('pengumuman.admin')] : ['label' => lang('Pengumuman.title')],
        ];
    }

    /**
     * The academic year asked for (`tahun`), else the current one, else the newest.
     *
     * @param list<array<string, mixed>> $years
     *
     * @return array<string, mixed>
     */
    public static function chosenYear(array $years, mixed $asked): array
    {
        foreach ($years as $year) {
            if (is_string($asked) && $asked === (string) $year['id']) {
                return $year;
            }
        }

        foreach ($years as $year) {
            if ((bool) $year['is_current']) {
                return $year;
            }
        }

        return $years[0] ?? throw PageNotFoundException::forPageNotFound();
    }

    /**
     * @return array<string, mixed>
     */
    public static function findOrFail(int $id): array
    {
        $row = model(AnnouncementModel::class, false)->find($id);

        if (! is_array($row)) {
            throw PageNotFoundException::forPageNotFound(lang('Pengumuman.notFound'));
        }

        return $row;
    }

    /**
     * Limits the list to one state, using the publish time at the moment of the request.
     */
    private static function whereState(BaseBuilder $query, string $state, string $now): void
    {
        if ($state === AnnouncementPresenter::DRAFT) {
            $query->where('a.status', AnnouncementModel::DRAFT);

            return;
        }

        $query->whereIn('a.status', [AnnouncementModel::APPROVED, AnnouncementModel::PUBLISHED]);

        if ($state === AnnouncementPresenter::LIVE) {
            $query->where('a.publish_at IS NOT NULL')->where('a.publish_at <=', $now);

            return;
        }

        $query->groupStart()->where('a.publish_at', null)->orWhere('a.publish_at >', $now)->groupEnd();
    }

    /**
     * One row of the list.
     *
     * @param array<string, mixed>             $row
     * @param array<int, array<string, mixed>> $waves wave rows of the year by id
     *
     * @return array<string, mixed>
     */
    private static function row(array $row, array $waves, string $now): array
    {
        $id    = (int) $row['id'];
        $state = AnnouncementPresenter::state($row, $now);

        return [
            'id'           => $id,
            'title'        => (string) $row['title'],
            'kind'         => (string) $row['kind'],
            'wave'         => $row['wave_id'] === null ? null : (string) ($waves[(int) $row['wave_id']]['name'] ?? ''),
            'state'        => $state,
            'statusCode'   => AnnouncementPresenter::STATUS_CODE[$state],
            'publishLabel' => AnnouncementPresenter::publishLabel($row, $now),
            'url'          => url_to('pengumuman.lihat', $id),
        ];
    }

    /**
     * "Siti Aminah, 5 Januari 2027, 08.00 WIB" (or the date alone when nobody is recorded).
     */
    private static function userLine(?int $userId, mixed $at): ?string
    {
        $when = $at === null || $at === '' ? null : tanggal_indo((string) $at, true);
        $name = null;

        if ($userId !== null) {
            $user = model(UserModel::class, false)->withDeleted()->find($userId);
            $name = $user === null ? lang('Pengumuman.unknownUser') : (string) ($user->full_name ?? $user->username);
        }

        if ($name === null) {
            return $when;
        }

        return $when === null ? $name : lang('Pengumuman.byOn', [$name, $when]);
    }
}
