<?php

declare(strict_types=1);

namespace Modules\DaftarUlang\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RedirectResponse;
use DomainException;
use Modules\DaftarUlang\Services\ReregistrationService;
use Modules\Pendaftaran\Models\RegistrationModel;

/**
 * Status actions of the workspace (D-127, D-160), each back to the workspace with a flash message:
 *
 * - POST mulai: belum → dalam_proses;
 * - POST konfirmasi: → sudah; with blockers only for daftar-ulang.setujui with `reason` (exception);
 * - POST mundur / batal: → mengundurkan_diri / batal with `reason`;
 * - POST buka (daftar-ulang.setujui, route filter): back to dalam_proses with `reason`;
 * - POST catatan: `notes`.
 *
 * Field errors come back as `errors` (reason, notes); refusals as the flash `error`.
 */
class WorkspaceAksi extends BaseController
{
    public function start(int $id): RedirectResponse
    {
        return $this->run($id, static function () use ($id): string {
            $started = (new ReregistrationService())->start($id, (int) auth()->id());

            return lang($started ? 'DaftarUlang.startDone' : 'DaftarUlang.startAlready');
        });
    }

    public function confirm(int $id): RedirectResponse
    {
        $reason   = $this->text('reason');
        $approver = auth()->user()?->can('daftar-ulang.setujui') === true;

        $row = model(RegistrationModel::class, false)->withStudent($id);

        // An exception needs a reason: shown under the field of the confirmation dialog.
        if ($approver && $row !== null && ReregistrationService::blockers($row) !== [] && ($error = ReregistrationService::checkReason($reason)) !== null) {
            return $this->back($id)->withInput()->with('errors', ['reason' => $error]);
        }

        return $this->run($id, static function () use ($id, $reason, $approver): string {
            $result = (new ReregistrationService())->confirm($id, (int) auth()->id(), $approver, $reason);

            return lang($result['exception'] ? 'DaftarUlang.confirmDoneException' : 'DaftarUlang.confirmDone', [$result['proofNumber']]);
        });
    }

    public function withdraw(int $id): RedirectResponse
    {
        return $this->withReason($id, static fn (ReregistrationService $s, string $reason) => $s->withdraw($id, $reason, (int) auth()->id()), 'DaftarUlang.withdrawDone');
    }

    public function cancel(int $id): RedirectResponse
    {
        return $this->withReason($id, static fn (ReregistrationService $s, string $reason) => $s->cancel($id, $reason, (int) auth()->id()), 'DaftarUlang.cancelDone');
    }

    public function reopen(int $id): RedirectResponse
    {
        return $this->withReason($id, static fn (ReregistrationService $s, string $reason) => $s->reopen($id, $reason, (int) auth()->id()), 'DaftarUlang.reopenDone');
    }

    public function notes(int $id): RedirectResponse
    {
        $notes = $this->text('notes');

        if (mb_strlen($notes) > ReregistrationService::NOTES_MAX) {
            return $this->back($id)->withInput()->with('errors', ['notes' => lang('DaftarUlang.notesTooLong', [ReregistrationService::NOTES_MAX])]);
        }

        return $this->run($id, static function () use ($id, $notes): string {
            $saved = (new ReregistrationService())->saveNotes($id, $notes, (int) auth()->id());

            return lang($saved ? 'DaftarUlang.notesDone' : 'DaftarUlang.nothingChanged');
        });
    }

    /**
     * @param callable(ReregistrationService, string): void $action
     */
    private function withReason(int $id, callable $action, string $done): RedirectResponse
    {
        $reason = $this->text('reason');
        $error  = ReregistrationService::checkReason($reason);

        if ($error !== null) {
            return $this->back($id)->withInput()->with('errors', ['reason' => $error]);
        }

        return $this->run($id, static function () use ($action, $reason, $done): string {
            $action(new ReregistrationService(), $reason);

            return lang($done);
        });
    }

    /**
     * Runs an action: its message as the flash `message`, a refusal as `error`.
     *
     * @param callable(): string $action
     */
    private function run(int $id, callable $action): RedirectResponse
    {
        try {
            $message = $action();
        } catch (DomainException $e) {
            return $this->back($id)->with('error', $e->getMessage());
        }

        return $this->back($id)->with('message', $message);
    }

    private function back(int $id): RedirectResponse
    {
        return redirect()->to(url_to('daftar-ulang.workspace', $id));
    }

    private function text(string $field): string
    {
        $value = $this->request->getPost($field);

        return is_scalar($value) ? trim((string) $value) : '';
    }
}
