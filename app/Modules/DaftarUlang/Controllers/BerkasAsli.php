<?php

declare(strict_types=1);

namespace Modules\DaftarUlang\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RedirectResponse;
use DomainException;
use Modules\DaftarUlang\Models\ReregistrationDocumentModel;
use Modules\DaftarUlang\Services\PaperOriginals;
use Modules\DaftarUlang\Services\ReregistrationService;

/**
 * Paper originals of the workspace (Berkas Asli tab, D-127, D-160), each back to the workspace with a flash
 * message: POST berkas/<type>/terima, /kembalikan, /batalkan (`reason`) and /catatan (`note`).
 * Field errors come back as `errors` (reason, note); refusals as the flash `error`.
 */
class BerkasAsli extends BaseController
{
    public function receive(int $id, int $typeId): RedirectResponse
    {
        return $this->run($id, static function (PaperOriginals $originals) use ($id, $typeId): string {
            $originals->receive($id, $typeId, (int) auth()->id());

            return lang('DaftarUlang.originals.receiveDone');
        });
    }

    public function giveBack(int $id, int $typeId): RedirectResponse
    {
        return $this->run($id, static function (PaperOriginals $originals) use ($id, $typeId): string {
            $originals->giveBack($id, $typeId, (int) auth()->id());

            return lang('DaftarUlang.originals.returnDone');
        });
    }

    public function clear(int $id, int $typeId): RedirectResponse
    {
        $reason = $this->text('reason');
        $error  = ReregistrationService::checkReason($reason);

        if ($error !== null) {
            return $this->back($id)->withInput()->with('errors', ['reason' => $error]);
        }

        return $this->run($id, static function (PaperOriginals $originals) use ($id, $typeId, $reason): string {
            $originals->clear($id, $typeId, $reason, (int) auth()->id());

            return lang('DaftarUlang.originals.clearDone');
        });
    }

    public function note(int $id, int $typeId): RedirectResponse
    {
        $note = $this->text('note');

        if (mb_strlen($note) > ReregistrationDocumentModel::NOTE_MAX) {
            return $this->back($id)->withInput()->with('errors', ['note' => lang('DaftarUlang.originals.noteTooLong', [ReregistrationDocumentModel::NOTE_MAX])]);
        }

        return $this->run($id, static function (PaperOriginals $originals) use ($id, $typeId, $note): string {
            $saved = $originals->saveNote($id, $typeId, $note, (int) auth()->id());

            return lang($saved ? 'DaftarUlang.originals.noteDone' : 'DaftarUlang.nothingChanged');
        });
    }

    /**
     * @param callable(PaperOriginals): string $action
     */
    private function run(int $id, callable $action): RedirectResponse
    {
        try {
            $message = $action(new PaperOriginals());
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
