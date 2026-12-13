<?php

declare(strict_types=1);

namespace Modules\Tes\Controllers;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use DomainException;
use Modules\Kartu\Services\CardPdf;
use Modules\Pendaftaran\Models\RegistrationModel;
use Modules\Tes\Libraries\TestSchedule;
use Modules\Tes\Models\TestAssignmentModel;
use Modules\Tes\Models\TestSessionModel;
use Modules\Tes\Services\Attendance;
use Modules\Tes\Services\Scheduler;
use Modules\Tes\Services\SchedulerException;

/**
 * Attendance of one test session (FR-TEST-03, D-061, D-064; "selesai" from D-123), permission tes.kehadiran,
 * React page `Tes/KehadiranSesi`: session facts and counts, the card scanner (a scan or a typed number shows
 * who it is; "Catat Hadir" records it), the roster with Hadir / Tidak hadir / Selesai / Batalkan, "Tandai
 * sisanya tidak hadir" and the attendance sheet PDF. Someone seated in another session (or not seated) can be
 * moved here and marked present in one step (reason "Hadir di sesi lain", logged by the Scheduler).
 *
 * Every write goes through Attendance (audited, registrations.test_status follows) or the Scheduler, and
 * redirects back to the session with a flash message. The participant shown in the scan panel comes from
 * the flash key `pindai` (after a scan or a search) or `?peserta=<registration id>` (search results).
 */
class KehadiranSesi extends BaseController
{
    /**
     * GET admin/tes/kehadiran/sesi/{id}.
     */
    public function show(int $id): ResponseInterface
    {
        $session = $this->findSession($id);
        $roster  = (new Attendance())->roster($id);
        $card    = Kehadiran::card($session, Kehadiran::waveNames((int) $session['academic_year_id']));
        $name    = $card['label'] !== '' ? $card['label'] : $card['room'];
        $shown   = (int) (session()->getFlashdata('pindai') ?? $this->request->getGet('peserta') ?? 0);

        return Inertia::render('Tes/KehadiranSesi', [
            'title'       => lang('TesKehadiran.sessionTitle', [$name]),
            'description' => implode(' · ', array_filter([$card['day'], $card['time'], $card['room'], $card['location']])),
            'breadcrumbs' => [...Kehadiran::breadcrumbs(true), ['label' => $name]],
            'session'     => $card + [
                'endsAt' => self::clock((string) $session['ends_at']),
                'full'   => $card['counts']['seated'] >= $card['quota'],
            ],
            'counts' => Attendance::counts($roster),
            'roster' => array_map(static fn (array $row): array => [
                'id'         => (int) $row['registration_id'],
                'seat'       => $row['seat_number'] === null ? null : (int) $row['seat_number'],
                'number'     => (string) $row['registration_number'],
                'name'       => (string) $row['full_name'],
                'className'  => (string) ($row['class_name'] ?? ''),
                'status'     => (string) $row['status'],
                'attendedAt' => $row['attended_at'] === null ? null : self::clock((string) $row['attended_at']),
            ], $roster),
            'scan'  => $shown > 0 ? $this->scanResult($shown, $session) : null,
            'links' => [
                'scan'      => url_to('tes.kehadiran.pindai', $id),
                'record'    => url_to('tes.kehadiran.catat', $id),
                'remaining' => url_to('tes.kehadiran.sisa', $id),
                'move'      => url_to('tes.kehadiran.pindah', $id),
                'sheet'     => url_to('tes.daftarHadir', $id),
                'back'      => url_to('tes.kehadiran'),
            ],
        ], lang: ['TesKehadiran', 'Status', 'App']);
    }

    /**
     * POST admin/tes/kehadiran/sesi/{id}/pindai: kode = card URL, card code or registration number. Shows the
     * applicant in the scan panel; nothing is recorded yet.
     */
    public function scan(int $id): RedirectResponse
    {
        $this->findSession($id);
        $input = trim((string) $this->request->getPost('kode'));

        if ($input === '') {
            return $this->back($id)->with('error', lang('TesKehadiran.codeRequired'));
        }

        try {
            $found = (new Attendance())->resolve($input);
        } catch (DomainException $e) {
            return $this->back($id)->with('error', $e->getMessage());
        }

        if ($found === null) {
            return $this->back($id)->with('error', lang('TesKehadiran.scanNotFound', [mb_substr($input, 0, 40)]));
        }

        if ($found['applicant']['status'] === 'cancelled') {
            return $this->back($id)->with('error', lang('TesKehadiran.scanCancelled', [$found['applicant']['full_name']]));
        }

        return self::openWith($id, (int) $found['applicant']['id']);
    }

    /**
     * GET admin/tes/kehadiran/foto/{registration id}: the card photo (JPEG) of a test participant, so staff with
     * tes.kehadiran only can compare the face while scanning. Only for a registration with a test seat that is
     * not cancelled; never cached by the browser or a proxy. 404 otherwise (no photo, Berkas or Kartu off).
     */
    public function photo(int $registrationId): ResponseInterface
    {
        $path = self::photoPath($registrationId);

        if ($path === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $this->response->removeHeader('Cache-Control');

        return $this->response
            ->setHeader('Content-Type', 'image/jpeg')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody((string) file_get_contents($path));
    }

    /**
     * Absolute path of the card photo of a seated, not cancelled participant, or null.
     */
    private static function photoPath(int $registrationId): ?string
    {
        if (! service('modules')->isEnabled('Kartu')) {
            return null;
        }

        $applicant = model(RegistrationModel::class, false)->withStudent($registrationId);

        if ($applicant === null || $applicant['status'] === 'cancelled'
                                || model(TestAssignmentModel::class, false)->forRegistration($registrationId) === null) {
            return null;
        }

        $path = CardPdf::photoPath($applicant);

        return $path !== null && is_file($path) ? $path : null;
    }

    /**
     * POST admin/tes/kehadiran/sesi/{id}/catat: registration_id, status (present, absent, finished, pending =
     * undo back to "Belum tes"), pindai (1 = keep the applicant in the scan panel). Only for a participant of
     * this session.
     */
    public function record(int $id): RedirectResponse
    {
        $this->findSession($id);
        $registrationId = (int) $this->request->getPost('registration_id');
        $status         = (string) $this->request->getPost('status');

        try {
            $result = (new Attendance())->record($registrationId, $status, (int) auth()->id(), $id);
        } catch (DomainException $e) {
            return $this->back($id)->with('error', $e->getMessage());
        }

        $name    = (string) (model(RegistrationModel::class, false)->withStudent($registrationId)['full_name'] ?? '');
        $message = $result['changed'] ? lang('TesKehadiran.recorded.' . $status, [$name]) : lang('TesKehadiran.unchanged', [$name]);
        $back    = $this->back($id)->with('message', $message);

        return (string) $this->request->getPost('pindai') === '1' ? $back->with('pindai', $registrationId) : $back;
    }

    /**
     * POST admin/tes/kehadiran/sesi/{id}/sisa: after the session's end, everyone still "Belum tes" becomes
     * "Tidak hadir".
     */
    public function remaining(int $id): RedirectResponse
    {
        $this->findSession($id);

        try {
            $count = (new Attendance())->markRemainingAbsent($id, (int) auth()->id());
        } catch (DomainException $e) {
            return $this->back($id)->with('error', $e->getMessage());
        }

        return $this->back($id)->with('message', $count === 0 ? lang('TesKehadiran.allAbsentNone') : lang('TesKehadiran.allAbsentDone', [$count]));
    }

    /**
     * POST admin/tes/kehadiran/sesi/{id}/pindahkan: registration_id, lebih_kuota (1 = staff confirmed a full
     * session). Seats a walk-in here (Scheduler::move with the reason "Hadir di sesi lain", or assign when
     * they had no seat) and marks them present (D-061).
     */
    public function move(int $id): RedirectResponse
    {
        $this->findSession($id);
        $registrationId = (int) $this->request->getPost('registration_id');
        $staffId        = (int) auth()->id();
        $applicant      = model(RegistrationModel::class, false)->withStudent($registrationId);

        if ($applicant === null) {
            return $this->back($id)->with('error', lang('TesKehadiran.notApplicant'));
        }

        if ($applicant['status'] === 'cancelled') {
            return $this->back($id)->with('error', lang('TesKehadiran.cancelled'));
        }

        try {
            $current   = model(TestAssignmentModel::class, false)->forRegistration($registrationId);
            $scheduler = new Scheduler();
            $overQuota = (string) $this->request->getPost('lebih_kuota') === '1';

            if ($current === null) {
                $scheduler->assign($registrationId, $id, $staffId, lang('TesKehadiran.moveReason'), $overQuota);
            } elseif ((int) $current['session_id'] !== $id) {
                $scheduler->move($registrationId, $id, $staffId, lang('TesKehadiran.moveReason'), $overQuota);
            }

            (new Attendance())->record($registrationId, TestAssignmentModel::PRESENT, $staffId, $id);
        } catch (DomainException|SchedulerException $e) {
            return $this->back($id)->with('error', $e->getMessage())->with('pindai', $registrationId);
        }

        return $this->back($id)->with('message', lang('TesKehadiran.moveDone', [$applicant['full_name']]))->with('pindai', $registrationId);
    }

    /**
     * Redirect to a session's page with the applicant in the scan panel.
     */
    public static function openWith(int $sessionId, int $registrationId): RedirectResponse
    {
        return redirect()->to(url_to('tes.kehadiran.sesi', $sessionId))->with('pindai', $registrationId);
    }

    /**
     * The scan panel's applicant: who it is and where they are seated.
     * state "here" (seated in this session), "elsewhere" (another session) or "unscheduled".
     *
     * @param array<string, mixed> $session the page's session (withStats row)
     *
     * @return array<string, mixed>|null null when the registration is gone or cancelled
     */
    private function scanResult(int $registrationId, array $session): ?array
    {
        $applicant = model(RegistrationModel::class, false)->withStudent($registrationId);

        if ($applicant === null || $applicant['status'] === 'cancelled') {
            return null;
        }

        $seat  = model(TestAssignmentModel::class, false)->forRegistration($registrationId);
        $here  = $seat !== null && (int) $seat['session_id'] === (int) $session['id'];
        $name  = (string) $applicant['full_name'];
        $state = $here ? 'here' : ($seat === null ? 'unscheduled' : 'elsewhere');

        return [
            'state'     => $state,
            'applicant' => [
                'id'         => $registrationId,
                'number'     => (string) $applicant['registration_number'],
                'name'       => $name,
                'gender'     => (string) ($applicant['gender'] ?? ''),
                'className'  => (string) ($applicant['class_name'] ?? ''),
                'seat'       => $here && $seat['seat_number'] !== null ? (int) $seat['seat_number'] : null,
                'status'     => $here ? (string) $seat['status'] : null,
                'attendedAt' => $here && $seat['attended_at'] !== null ? self::clock((string) $seat['attended_at']) : null,
                'photo'      => $seat !== null && self::photoPath($registrationId) !== null ? url_to('tes.kehadiran.foto', $registrationId) : null,
            ],
            'message' => match ($state) {
                'elsewhere'   => lang('TesKehadiran.scanElsewhere', [$name]),
                'unscheduled' => lang('TesKehadiran.scanUnscheduled', [$name]),
                default       => null,
            },
            'other' => $state === 'elsewhere' ? [
                'label' => lang('TesKehadiran.scheduledAt', [TestSchedule::sessionLabel($seat)]),
                'url'   => url_to('tes.kehadiran.sesi', (int) $seat['session_id']) . '?peserta=' . $registrationId,
            ] : null,
        ];
    }

    private function back(int $sessionId): RedirectResponse
    {
        return redirect()->to(url_to('tes.kehadiran.sesi', $sessionId));
    }

    /**
     * @return array<string, mixed> TestSessionModel::withStats() row
     */
    private function findSession(int $id): array
    {
        $session = model(TestSessionModel::class, false)->findWithStats($id);

        if ($session === null) {
            throw PageNotFoundException::forPageNotFound(lang('TesKehadiran.notFound'));
        }

        return $session;
    }

    /**
     * "07.42" from a TIME or DATETIME value.
     */
    private static function clock(string $value): string
    {
        $time = strlen($value) > 8 ? substr($value, 11, 5) : substr($value, 0, 5);

        return str_replace(':', '.', $time);
    }
}
