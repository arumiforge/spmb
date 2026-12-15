<?php

declare(strict_types=1);

namespace Modules\Pengumuman\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RedirectResponse;
use DomainException;
use Modules\Pengumuman\Services\AnnouncementPresenter;
use Modules\Pengumuman\Services\AnnouncementService;

/**
 * The approval steps of an announcement (overhaul stage 13, D-124, D-156), permission pengumuman.setujui (Admin
 * Sekolah and Super Admin, D-130). Each comes back to the detail page with a flash message; field errors come back
 * as `errors` (publish_at, alasan).
 *
 * - "Setujui dan jadwalkan" (POST setujui, `publish_at` datetime-local, empty = now): a draft becomes approved and is
 *   visible from that time (a time already past counts as now);
 * - "Kembalikan ke draf" (POST kembalikan, `alasan` 5–255 characters): off the website again, editable;
 * - "Terbitkan sekarang" (POST terbitkan): visible now and marked published (ResultPublisher).
 */
class PengumumanPersetujuan extends BaseController
{
    public function approve(int $id): RedirectResponse
    {
        $row    = Pengumuman::findOrFail($id);
        $posted = trim((string) $this->request->getPost('publish_at'));
        $now    = AnnouncementPresenter::now();
        $when   = $posted === '' ? $now : AnnouncementPresenter::fromInput($posted);

        if ($when === null) {
            return $this->back($id)->withInput()->with('errors', ['publish_at' => lang('Pengumuman.publishAtInvalid')]);
        }

        $when = max($when, $now);

        try {
            (new AnnouncementService())->approve($id, $when, $this->userId());
        } catch (DomainException $e) {
            return $this->back($id)->with('error', $e->getMessage());
        }

        $message = $when <= $now
            ? lang('Pengumuman.approvedNow', [(string) $row['title']])
            : lang('Pengumuman.approvedLater', [(string) $row['title'], tanggal_indo($when, true)]);

        return $this->back($id)->with('message', $message);
    }

    public function returnToDraft(int $id): RedirectResponse
    {
        $row    = Pengumuman::findOrFail($id);
        $reason = trim((string) preg_replace('/\s+/u', ' ', (string) $this->request->getPost('alasan')));

        if (mb_strlen($reason) < AnnouncementService::REASON_MIN) {
            return $this->back($id)->withInput()->with('errors', ['alasan' => lang('Pengumuman.reasonRequired', [AnnouncementService::REASON_MIN])]);
        }

        if (mb_strlen($reason) > AnnouncementService::REASON_MAX) {
            return $this->back($id)->withInput()->with('errors', ['alasan' => lang('Pengumuman.reasonTooLong', [AnnouncementService::REASON_MAX])]);
        }

        try {
            (new AnnouncementService())->returnToDraft($id, $reason);
        } catch (DomainException $e) {
            return $this->back($id)->with('error', $e->getMessage());
        }

        return $this->back($id)->with('message', lang('Pengumuman.returned', [(string) $row['title']]));
    }

    public function publishNow(int $id): RedirectResponse
    {
        $row = Pengumuman::findOrFail($id);

        try {
            (new AnnouncementService())->publishNow($id, $this->userId());
        } catch (DomainException $e) {
            return $this->back($id)->with('error', $e->getMessage());
        }

        return $this->back($id)->with('message', lang('Pengumuman.published', [(string) $row['title']]));
    }

    private function userId(): ?int
    {
        $id = auth()->id();

        return $id === null ? null : (int) $id;
    }

    private function back(int $id): RedirectResponse
    {
        return redirect()->to(url_to('pengumuman.lihat', $id));
    }
}
