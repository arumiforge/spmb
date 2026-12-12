<?php

declare(strict_types=1);

namespace Modules\Tes\Controllers;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Pendaftaran\Models\RegistrationModel;
use Modules\Tes\Libraries\TestSchedule;
use Modules\Tes\Models\TestAssignmentModel;
use Modules\Tes\Models\TestScheduleChangeModel;
use Modules\Tes\Services\Scheduler;
use Modules\Tes\Services\SchedulerException;

/**
 * One applicant's test seat (React page `Tes/JadwalPendaftar`, tes.kehadiran): the current seat, the sessions
 * it can be given or moved to with their free seats, give / move / remove, and the applicant's change
 * history. Every change goes through Services\Scheduler (logged and audited). A full session is accepted only
 * from staff with tes.atur who tick "Tetap masukkan walau sesi penuh"; past sessions are offered for a move
 * only to them as well (D-064). Cancelled registrations are refused; deleted ones are not found.
 */
class JadwalPendaftar extends BaseController
{
    public const REASON_MAX = 255;

    public function index(int $id): ResponseInterface
    {
        $registration = $this->registration($id);
        $cancelled    = $registration['status'] === 'cancelled';
        $current      = model(TestAssignmentModel::class, false)->forRegistration($id);
        $user         = auth()->user();
        $atur         = $user->can('tes.atur');
        $canView      = $user->can('pendaftar.view');
        $present      = $current !== null && $current['status'] === TestAssignmentModel::PRESENT;
        $choices      = $cancelled ? [] : (new Scheduler())->choicesFor($registration, $current === null ? null : (int) $current['session_id'], $current !== null && $atur);
        $today        = date('Y-m-d');
        $number       = (string) $registration['registration_number'];
        $changes      = model(TestScheduleChangeModel::class)->detailed(['registration_id' => $id])->findAll(50);

        return Inertia::render('Tes/JadwalPendaftar', [
            'title'       => lang($current === null && ! $cancelled ? 'TesPenjadwalan.seatTitleAssign' : 'TesPenjadwalan.seatTitleMove'),
            'description' => $number . ' · ' . $registration['full_name'],
            'breadcrumbs' => [
                ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
                ['label' => lang('Tes.breadcrumb')],
                ['label' => lang('TesPenjadwalan.participantsTitle'), 'url' => url_to('tes.peserta')],
                ['label' => $number],
            ],
            'registration' => [
                'id'        => $id,
                'number'    => $number,
                'name'      => (string) $registration['full_name'],
                'className' => (string) $registration['class_name'],
                'waveName'  => (string) $registration['wave_name'],
                'cancelled' => $cancelled,
            ],
            'seat' => $current === null || $cancelled ? null : [
                'label'        => TestSchedule::sessionLabel($current),
                'day'          => TestSchedule::dayLabel((string) $current['test_date']),
                'time'         => TestSchedule::timeLabel((string) $current['starts_at'], (string) $current['ends_at']),
                'sessionLabel' => trim((string) $current['session_label']) === '' ? null : (string) $current['session_label'],
                'room'         => (string) $current['room_name'],
                'location'     => trim((string) $current['room_location']) === '' ? null : (string) $current['room_location'],
                'number'       => $current['seat_number'] === null ? null : (int) $current['seat_number'],
                'attendance'   => (string) $current['status'],
                'attendedAt'   => empty($current['attended_at']) ? null : tanggal_indo((string) $current['attended_at'], true),
                'past'         => (string) $current['test_date'] < $today,
            ],
            'choices' => array_map(static fn (array $s): array => [
                'value'        => (string) $s['id'],
                'label'        => TestSchedule::sessionLabel($s),
                'sessionLabel' => trim((string) $s['label']) === '' ? null : (string) $s['label'],
                'free'         => (int) $s['free'],
                'quota'        => (int) $s['quota'],
                'past'         => (string) $s['test_date'] < $today,
            ], $choices),
            'canOverQuota' => $atur,
            'minReason'    => Scheduler::MIN_REASON,
            'maxReason'    => self::REASON_MAX,
            'notice'       => $cancelled ? lang($current === null ? 'TesPenjadwalan.cancelledNoSeat' : 'TesPenjadwalan.cancelledNote') : null,
            'actions'      => [
                'assign' => ! $cancelled && $current === null ? url_to('tes.jadwal-pendaftar.assign', $id) : null,
                'move'   => ! $cancelled && $current !== null ? url_to('tes.jadwal-pendaftar.move', $id) : null,
                'remove' => ! $cancelled && $current !== null && ! $present ? url_to('tes.jadwal-pendaftar.remove', $id) : null,
            ],
            'removeNote' => ! $cancelled && $present ? lang('TesPenjadwalan.err.alreadyPresent') : null,
            'history'    => array_map(static fn (array $row): array => RiwayatJadwal::changeRow($row, $canView), $changes),
            'links'      => [
                'detail'       => $canView ? url_to('pendaftar.detail', $id) : null,
                'participants' => url_to('tes.peserta'),
                'log'          => url_to('tes.riwayat-jadwal') . '?' . http_build_query(['q' => $number]),
                'sessions'     => $atur ? url_to('tes.sesi') : null,
            ],
        ], lang: ['TesPenjadwalan', 'Tes', 'Status', 'App']);
    }

    /**
     * POST /admin/pendaftar/<id>/tes/beri: a first seat (session_id, optional reason, over_quota).
     */
    public function assign(int $id): RedirectResponse
    {
        $registration = $this->registration($id);

        if (($refused = $this->refuseCancelled($registration)) !== null) {
            return $refused;
        }

        $sessionId = (int) $this->request->getPost('session_id');
        $reason    = trim((string) $this->request->getPost('reason'));
        $errors    = $this->checkInput($sessionId, $reason, false);

        if ($errors !== []) {
            return $this->back($id)->withInput()->with('errors', $errors);
        }

        try {
            $seat = (new Scheduler())->assign($id, $sessionId, (int) auth()->id(), $reason, $this->overQuota());
        } catch (SchedulerException $e) {
            return $this->back($id)->withInput()->with('errors', ['session_id' => $e->getMessage()]);
        }

        return $this->back($id)->with('message', lang('TesPenjadwalan.assigned', [$registration['full_name'], TestSchedule::sessionLabel($seat)]));
    }

    /**
     * POST /admin/pendaftar/<id>/tes/pindah: another session (session_id, reason, over_quota).
     */
    public function move(int $id): RedirectResponse
    {
        $registration = $this->registration($id);

        if (($refused = $this->refuseCancelled($registration)) !== null) {
            return $refused;
        }

        $sessionId = (int) $this->request->getPost('session_id');
        $reason    = trim((string) $this->request->getPost('reason'));
        $errors    = $this->checkInput($sessionId, $reason, true);

        if ($errors !== []) {
            return $this->back($id)->withInput()->with('errors', $errors);
        }

        try {
            $seat = (new Scheduler())->move($id, $sessionId, (int) auth()->id(), $reason, $this->overQuota());
        } catch (SchedulerException $e) {
            return $this->back($id)->withInput()->with('errors', ['session_id' => $e->getMessage()]);
        }

        return $this->back($id)->with('message', lang('TesPenjadwalan.moved', [$registration['full_name'], TestSchedule::sessionLabel($seat)]));
    }

    /**
     * POST /admin/pendaftar/<id>/tes/keluarkan: out of the test schedule (reason).
     */
    public function remove(int $id): RedirectResponse
    {
        $registration = $this->registration($id);

        if (($refused = $this->refuseCancelled($registration)) !== null) {
            return $refused;
        }

        $reason = trim((string) $this->request->getPost('reason'));
        $errors = self::checkReason($reason, true);

        if ($errors !== []) {
            return $this->back($id)->withInput()->with('errors', $errors);
        }

        try {
            (new Scheduler())->remove($id, (int) auth()->id(), $reason);
        } catch (SchedulerException $e) {
            return $this->back($id)->with('error', $e->getMessage());
        }

        return $this->back($id)->with('message', lang('TesPenjadwalan.removed', [$registration['full_name']]));
    }

    /**
     * The registration (not deleted) with student, class and wave, or a 404 with a friendly message.
     *
     * @return array<string, mixed>
     */
    private function registration(int $id): array
    {
        $registration = model(RegistrationModel::class, false)->withStudent($id);

        if ($registration === null) {
            throw PageNotFoundException::forPageNotFound(lang('TesPenjadwalan.err.applicantMissing'));
        }

        return $registration;
    }

    /**
     * @param array<string, mixed> $registration
     */
    private function refuseCancelled(array $registration): ?RedirectResponse
    {
        return $registration['status'] === 'cancelled'
            ? $this->back((int) $registration['id'])->with('error', lang('TesPenjadwalan.err.applicantCancelled'))
            : null;
    }

    /**
     * @return array<string, string> field => message
     */
    private function checkInput(int $sessionId, string $reason, bool $reasonRequired): array
    {
        $errors = $sessionId > 0 ? [] : ['session_id' => lang('TesPenjadwalan.err.sessionRequired')];

        return $errors + self::checkReason($reason, $reasonRequired);
    }

    /**
     * @return array<string, string> field => message
     */
    private static function checkReason(string $reason, bool $required): array
    {
        if ($required && mb_strlen($reason) < Scheduler::MIN_REASON) {
            return ['reason' => lang('TesPenjadwalan.err.reason', [Scheduler::MIN_REASON])];
        }

        if (mb_strlen($reason) > self::REASON_MAX) {
            return ['reason' => lang('TesPenjadwalan.err.reasonTooLong', [self::REASON_MAX])];
        }

        return [];
    }

    /**
     * A full session is accepted only when staff with tes.atur ticked the box.
     */
    private function overQuota(): bool
    {
        return in_array((string) $this->request->getPost('over_quota'), ['1', 'true', 'on'], true) && auth()->user()->can('tes.atur');
    }

    private function back(int $id): RedirectResponse
    {
        return redirect()->to(url_to('tes.jadwal-pendaftar', $id));
    }
}
