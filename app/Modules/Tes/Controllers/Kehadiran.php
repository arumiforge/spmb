<?php

declare(strict_types=1);

namespace Modules\Tes\Controllers;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use DomainException;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Pendaftaran\Models\RegistrationWaveModel;
use Modules\Tes\Libraries\TestSchedule;
use Modules\Tes\Models\TestSessionModel;
use Modules\Tes\Services\Attendance;

/**
 * Kehadiran Tes (FR-TEST-03, D-061), permission tes.kehadiran: the sessions of the current academic year
 * (today's first, then upcoming and past by date) and "Cari peserta", which finds an applicant by card,
 * number or name and opens their session with them ready to be marked present (React page `Tes/Kehadiran`).
 * The roster of one session is KehadiranSesi.
 */
class Kehadiran extends BaseController
{
    /**
     * GET admin/tes/kehadiran.
     */
    public function index(): ResponseInterface
    {
        $yearId   = model(AcademicYearModel::class, false)->currentId();
        $today    = date('Y-m-d');
        $waves    = self::waveNames($yearId);
        $sessions = array_map(static fn (array $row): array => self::card($row, $waves), model(TestSessionModel::class, false)->withStats(['academic_year_id' => $yearId]));

        return Inertia::render('Tes/Kehadiran', [
            'title'       => lang('TesKehadiran.title'),
            'description' => lang('TesKehadiran.subtitle'),
            'breadcrumbs' => self::breadcrumbs(),
            'today'       => ['date' => $today, 'day' => TestSchedule::dayLabel($today)],
            'sessions'    => [
                'today'    => array_values(array_filter($sessions, static fn (array $s): bool => $s['date'] === $today)),
                'upcoming' => self::byDate(array_filter($sessions, static fn (array $s): bool => $s['date'] > $today)),
                'past'     => array_reverse(self::byDate(array_filter($sessions, static fn (array $s): bool => $s['date'] < $today))),
            ],
            'links' => ['find' => url_to('tes.kehadiran.cari')],
        ], lang: ['TesKehadiran', 'Status', 'App']);
    }

    /**
     * POST admin/tes/kehadiran/cari: q = card URL or code, registration number or (part of) a name. One
     * match opens the participant's session with them in the scan panel; several names come back as a list
     * (flash `found`).
     */
    public function find(): RedirectResponse
    {
        $query = trim((string) $this->request->getPost('q'));
        $back  = redirect()->to(url_to('tes.kehadiran'))->withInput();

        if ($query === '') {
            return $back->with('errors', ['q' => lang('TesKehadiran.findRequired')]);
        }

        try {
            $found = (new Attendance())->resolve($query);
        } catch (DomainException $e) {
            return $back->with('errors', ['q' => $e->getMessage()]);
        }

        if ($found !== null) {
            $applicant = $found['applicant'];
            $name      = (string) $applicant['full_name'];

            if ($applicant['status'] === 'cancelled') {
                return $back->with('errors', ['q' => lang('TesKehadiran.scanCancelled', [$name])]);
            }

            if ($found['schedule'] === null) {
                return $back->with('errors', ['q' => lang('TesKehadiran.scanUnscheduled', [$name])]);
            }

            return KehadiranSesi::openWith((int) $found['schedule']['session_id'], (int) $applicant['id']);
        }

        if (mb_strlen($query) < 3) {
            return $back->with('errors', ['q' => lang('TesKehadiran.findShort')]);
        }

        $matches = (new Attendance())->findByName(mb_substr($query, 0, 100), model(AcademicYearModel::class, false)->currentId());

        if ($matches === []) {
            return $back->with('errors', ['q' => lang('TesKehadiran.findNone', [mb_substr($query, 0, 60)])]);
        }

        if (count($matches) === 1) {
            return KehadiranSesi::openWith((int) $matches[0]['session_id'], (int) $matches[0]['registration_id']);
        }

        return $back->with('found', array_map(static fn (array $row): array => [
            'id'      => (int) $row['registration_id'],
            'number'  => (string) $row['registration_number'],
            'name'    => (string) $row['full_name'],
            'session' => TestSchedule::sessionLabel($row) . ((string) ($row['label'] ?? '') !== '' ? ' · ' . $row['label'] : ''),
            'url'     => url_to('tes.kehadiran.sesi', (int) $row['session_id']) . '?peserta=' . (int) $row['registration_id'],
        ], $matches));
    }

    /**
     * A session for the pages: facts, counts and its state now.
     *
     * @param array<string, mixed> $row   TestSessionModel::withStats() row
     * @param array<int, string>   $waves wave id => name
     *
     * @return array<string, mixed>
     */
    public static function card(array $row, array $waves = []): array
    {
        $filled  = (int) $row['filled'];
        $present = (int) $row['present'];
        $absent  = (int) $row['absent'];
        $pending = (int) $row['pending'];

        return [
            'id'       => (int) $row['id'],
            'label'    => (string) ($row['label'] ?? ''),
            'date'     => (string) $row['test_date'],
            'day'      => TestSchedule::dayLabel((string) $row['test_date']),
            'time'     => TestSchedule::timeLabel((string) $row['starts_at'], (string) $row['ends_at']),
            'room'     => (string) $row['room_name'],
            'location' => (string) ($row['room_location'] ?? ''),
            'wave'     => $row['wave_id'] === null ? null : ($waves[(int) $row['wave_id']] ?? null),
            'quota'    => (int) $row['quota'],
            'active'   => (bool) $row['is_active'],
            'state'    => Attendance::hasEnded($row) ? 'ended' : (Attendance::isRunning($row) ? 'now' : 'later'),
            'counts'   => [
                'seated'  => $filled,
                'present' => $present,
                'absent'  => $absent,
                // withStats() has no "finished" count: every other seated participant has finished.
                'finished' => max(0, $filled - $present - $absent - $pending),
                'pending'  => $pending,
            ],
            'url' => url_to('tes.kehadiran.sesi', (int) $row['id']),
        ];
    }

    /**
     * @return list<array{label: string, url?: string}>
     */
    public static function breadcrumbs(bool $linkSelf = false): array
    {
        return [
            ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
            ['label' => lang('Tes.breadcrumb')],
            $linkSelf ? ['label' => lang('TesKehadiran.title'), 'url' => url_to('tes.kehadiran')] : ['label' => lang('TesKehadiran.title')],
        ];
    }

    /**
     * @return array<int, string> wave id => name (deleted waves included, sessions may still point at them)
     */
    public static function waveNames(int $yearId): array
    {
        $names = [];

        foreach (model(RegistrationWaveModel::class, false)->withDeleted()->where('academic_year_id', $yearId)->findAll() as $wave) {
            $names[(int) $wave['id']] = (string) $wave['name'];
        }

        return $names;
    }

    /**
     * Session cards grouped by date, in date order.
     *
     * @param array<int, array<string, mixed>> $cards
     *
     * @return list<array{date: string, day: string, sessions: list<array<string, mixed>>}>
     */
    private static function byDate(array $cards): array
    {
        $days = [];

        foreach ($cards as $card) {
            $days[$card['date']] ??= ['date' => $card['date'], 'day' => $card['day'], 'sessions' => []];
            $days[$card['date']]['sessions'][] = $card;
        }

        return array_values($days);
    }
}
