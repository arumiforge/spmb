<?php

declare(strict_types=1);

namespace Modules\DaftarUlang\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\DaftarUlang\Services\InterviewService;
use Modules\DaftarUlang\Services\ProofPdf;

/**
 * GET admin/daftar-ulang/<registration id>/bukti (daftar-ulang.bukti, daftar-ulang.proses): the PDF proof of
 * re-registration (Services\ProofPdf), sent inline and privately. Only once re-registration is confirmed ("sudah");
 * before that the officer goes back to the workspace with a message. Reading only: printing changes no data.
 */
class Bukti extends BaseController
{
    public function show(int $id): RedirectResponse|ResponseInterface
    {
        if (InterviewService::registration($id) === null) {
            throw PageNotFoundException::forPageNotFound(lang('Wawancara.notFound'));
        }

        $data = ProofPdf::data($id);

        if ($data === null) {
            return redirect()->to(site_url('admin/daftar-ulang/' . $id))->with('error', lang('Wawancara.proof.notConfirmed'));
        }

        $this->response->removeHeader('Cache-Control');

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . ProofPdf::fileName($data['number']) . '"')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody((new ProofPdf())->render($data));
    }
}
