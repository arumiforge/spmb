<?php

declare(strict_types=1);

namespace Modules\Tes\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Pendaftaran\Models\RegistrationWaveModel;
use Modules\Tes\Libraries\AttendanceSheetPdf;
use Modules\Tes\Models\TestSessionModel;
use Modules\Tes\Services\Attendance;

/**
 * Printable attendance sheet of one session (tes.kehadiran): the participants of
 * Attendance::roster() with their class, and the session's wave. Reading only:
 * printing changes no data.
 */
class DaftarHadir extends BaseController
{
    public function show(int $id): ResponseInterface
    {
        $session = model(TestSessionModel::class, false)->findWithStats($id);

        if ($session === null) {
            throw PageNotFoundException::forPageNotFound(lang('TesKehadiran.notFound'));
        }

        $rows = (new Attendance())->roster($id);

        if ($session['wave_id'] !== null) {
            $session['wave_name'] = model(RegistrationWaveModel::class, false)->withDeleted()->find((int) $session['wave_id'])['name'] ?? null;
        }

        $file = 'daftar-hadir-' . $session['test_date'] . '-' . (preg_replace('/[^a-z0-9]+/', '-', strtolower((string) $session['room_name'])) ?: 'ruang') . '.pdf';

        $this->response->removeHeader('Cache-Control');

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . trim($file, '-') . '"')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody((new AttendanceSheetPdf())->render($session, $rows));
    }
}
