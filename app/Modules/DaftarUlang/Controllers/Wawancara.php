<?php

declare(strict_types=1);

namespace Modules\DaftarUlang\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use DomainException;
use Modules\DaftarUlang\Services\InterviewService;

/**
 * Interview writes of the workspace's Wawancara tab (D-126, D-161). Each answer goes back to the workspace
 * (admin/daftar-ulang/<id>) with a flash message, or with `errors` (guardians.<guardian id>.<field>, notes, reason)
 * and the tab keeps what was typed (the page reloads with preserved state).
 *
 * - POST admin/daftar-ulang/<id>/wawancara (wawancara.edit): save a draft;
 * - POST …/wawancara/selesai (wawancara.edit): save, check and finish;
 * - POST …/wawancara/buka (wawancara.edit): `reason` → back to "dalam proses";
 * - POST …/wawancara/pengecualian (daftar-ulang.setujui): `reason` → "pengecualian disetujui".
 */
class Wawancara extends BaseController
{
    public function save(int $id): RedirectResponse
    {
        return $this->answers($id, false);
    }

    public function finish(int $id): RedirectResponse
    {
        return $this->answers($id, true);
    }

    public function reopen(int $id): RedirectResponse
    {
        $this->registration($id);

        try {
            (new InterviewService())->reopen($id, self::text($this->request->getPost('reason')), (int) auth()->id());
        } catch (DomainException $e) {
            return $this->workspace($id)->with('error', $e->getMessage())->with('errors', ['reason' => $e->getMessage()]);
        }

        return $this->workspace($id)->with('message', lang('Wawancara.reopened'));
    }

    public function exception(int $id): RedirectResponse
    {
        $this->registration($id);

        try {
            (new InterviewService())->exception($id, self::text($this->request->getPost('reason')), (int) auth()->id());
        } catch (DomainException $e) {
            return $this->workspace($id)->with('error', $e->getMessage())->with('errors', ['reason' => $e->getMessage()]);
        }

        return $this->workspace($id)->with('message', lang('Wawancara.excepted'));
    }

    private function answers(int $id, bool $finish): RedirectResponse
    {
        $this->registration($id);
        $guardians = $this->request->getPost('guardians');
        $input     = ['guardians' => is_array($guardians) ? $guardians : [], 'notes' => $this->request->getPost('notes')];

        try {
            $result = (new InterviewService())->save($id, $input, (int) auth()->id(), $finish);
        } catch (DomainException $e) {
            return $this->workspace($id)->with('error', $e->getMessage());
        }

        if ($result['errors'] !== []) {
            return $this->workspace($id)->with('errors', $result['errors'])->with('error', lang('Wawancara.invalidInput'));
        }

        $message = match (true) {
            $finish              => 'Wawancara.finished',
            ! $result['changed'] => 'Wawancara.unchanged',
            default              => 'Wawancara.saved',
        };

        return $this->workspace($id)->with('message', lang($message));
    }

    /**
     * 404 for an unknown or deleted registration.
     */
    private function registration(int $id): void
    {
        if (InterviewService::registration($id) === null) {
            throw PageNotFoundException::forPageNotFound(lang('Wawancara.notFound'));
        }
    }

    private function workspace(int $id): RedirectResponse
    {
        return redirect()->to(site_url('admin/daftar-ulang/' . $id));
    }

    private static function text(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }
}
