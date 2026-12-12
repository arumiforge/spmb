<?php

declare(strict_types=1);

namespace Modules\Tes\Controllers;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use DateTimeImmutable;
use Modules\Tes\Libraries\TestSchedule;
use Modules\Tes\Models\TestHolidayModel;
use Modules\Tes\Models\TestSessionModel;

/**
 * Test calendar (FR-TEST-01, overhaul stage 9): the React page `Tes/Kalender` shows one month (`?bulan=YYYY-MM`)
 * with the sessions and seats of each day and the holidays, and adds or deletes holidays. A holiday is one date
 * or a range of dates with a name; it cannot be added on a day that already has sessions (D-059: no session on
 * a holiday). The month grid itself is built in the browser.
 */
class Kalender extends BaseController
{
    /**
     * Longest holiday range added at once, in days.
     */
    public const RANGE_MAX = 60;

    public const NOTE_MAX = 100;
    private const MONTHS  = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    public function index(): ResponseInterface
    {
        $param = (string) $this->request->getGet('bulan');
        $month = preg_match('/\A(19|20)\d{2}-(0[1-9]|1[0-2])\z/', $param) === 1
            ? new DateTimeImmutable($param . '-01')
            : new DateTimeImmutable(date('Y-m-01'));
        $first = $month->format('Y-m-d');
        $last  = $month->format('Y-m-t');

        $sessions = model(TestSessionModel::class)->withStats(['date_from' => $first, 'date_to' => $last]);
        $holidays = model(TestHolidayModel::class);
        $days     = [];

        foreach ($sessions as $row) {
            $date = (string) $row['test_date'];
            $days[$date] ??= ['date' => $date, 'day' => TestSchedule::dayLabel($date), 'sessions' => [], 'filled' => 0, 'quota' => 0];
            $days[$date]['sessions'][] = [
                'id'     => (int) $row['id'],
                'time'   => TestSchedule::timeLabel((string) $row['starts_at'], (string) $row['ends_at']),
                'label'  => (string) ($row['label'] ?? ''),
                'room'   => (string) $row['room_name'],
                'filled' => $row['filled'],
                'quota'  => (int) $row['quota'],
                'active' => (int) $row['is_active'] === 1,
            ];
            $days[$date]['filled'] += $row['filled'];
            $days[$date]['quota'] += (int) $row['quota'];
        }

        return Inertia::render('Tes/Kalender', [
            'title'       => lang('TesJadwal.calendarTitle'),
            'description' => lang('TesJadwal.calendarIntro'),
            'breadcrumbs' => [
                ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
                ['label' => lang('Tes.breadcrumb')],
                ['label' => lang('TesJadwal.calendarTitle')],
            ],
            'month'      => $month->format('Y-m'),
            'monthLabel' => self::MONTHS[(int) $month->format('n')] . ' ' . $month->format('Y'),
            'prev'       => $month->modify('-1 month')->format('Y-m'),
            'next'       => $month->modify('+1 month')->format('Y-m'),
            'thisMonth'  => date('Y-m'),
            'today'      => date('Y-m-d'),
            'days'       => array_values($days),
            'holidays'   => array_map(self::holiday(...), array_values($holidays->between($first, $last))),
            'upcoming'   => array_map(self::holiday(...), $holidays->upcoming($first)),
            'summary'    => [
                'days'     => count($days),
                'sessions' => count($sessions),
                'filled'   => array_sum(array_column($days, 'filled')),
                'quota'    => array_sum(array_column($days, 'quota')),
            ],
            'limits' => ['rangeMax' => self::RANGE_MAX, 'noteMax' => self::NOTE_MAX],
            'links'  => [
                'calendar'   => url_to('tes.kalender'),
                'addHoliday' => url_to('tes.kalender.libur'),
                'sessions'   => url_to('tes.sesi'),
                'addSession' => url_to('tes.sesi.tambah'),
                'generator'  => url_to('tes.sesi.buat-banyak'),
            ],
        ], lang: ['TesJadwal', 'Tes', 'App']);
    }

    /**
     * POST kalender/libur: `date`, optional `date_to` (a range, inclusive) and `note` (the name).
     * Dates that are already holidays are left as they are; a range with any session day is refused.
     */
    public function addHoliday(): RedirectResponse
    {
        $rules = [
            'date'    => ['label' => lang('TesJadwal.holidayDate'), 'rules' => 'required|valid_date[Y-m-d]', 'errors' => ['required' => lang('TesJadwal.errDate'), 'valid_date' => lang('TesJadwal.errDate')]],
            'date_to' => ['label' => lang('TesJadwal.holidayDateTo'), 'rules' => 'permit_empty|valid_date[Y-m-d]', 'errors' => ['valid_date' => lang('TesJadwal.errDate')]],
            'note'    => ['label' => lang('TesJadwal.holidayNote'), 'rules' => 'required|max_length[' . self::NOTE_MAX . ']', 'errors' => ['required' => lang('TesJadwal.holidayNoteRequired')]],
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $from = (string) $this->request->getPost('date');
        $to   = trim((string) $this->request->getPost('date_to')) ?: $from;
        $note = trim((string) $this->request->getPost('note'));
        $back = redirect()->to(url_to('tes.kalender') . '?bulan=' . substr($from, 0, 7));
        $span = (int) (new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->format('%r%a');

        if ($span < 0) {
            return $back->withInput()->with('errors', ['date_to' => lang('TesJadwal.genToBeforeFrom')]);
        }

        if ($span >= self::RANGE_MAX) {
            return $back->withInput()->with('errors', ['date_to' => lang('TesJadwal.holidayRangeTooLong', [self::RANGE_MAX])]);
        }

        $holidays = model(TestHolidayModel::class);
        $existing = $holidays->between($from, $to);
        $sessions = model(TestSessionModel::class);
        $dates    = [];

        for ($day = new DateTimeImmutable($from); $day->format('Y-m-d') <= $to; $day = $day->modify('+1 day')) {
            $date = $day->format('Y-m-d');

            if (isset($existing[$date])) {
                continue;
            }

            $count = $sessions->countOnDate($date);

            if ($count > 0) {
                return $back->withInput()->with('errors', ['date' => lang('TesJadwal.holidayHasSessions', [TestSchedule::dayLabel($date), $count])]);
            }

            $dates[] = $date;
        }

        if ($dates === []) {
            $key = $from === $to ? 'TesJadwal.holidayExists' : 'TesJadwal.holidaysExist';

            return $back->withInput()->with('errors', ['date' => lang($key, [TestSchedule::dayLabel($from)])]);
        }

        $db = db_connect();
        $db->transStart();

        foreach ($dates as $date) {
            $holidays->insert(['date' => $date, 'note' => $note]);
        }

        $db->transComplete();

        $message = count($dates) === 1
            ? lang('TesJadwal.holidayAdded', [TestSchedule::dayLabel($dates[0])])
            : lang('TesJadwal.holidaysAdded', [count($dates), $note]);

        return $back->with('message', $message);
    }

    public function deleteHoliday(int $id): RedirectResponse
    {
        $holidays = model(TestHolidayModel::class);
        $holiday  = $holidays->find($id);

        if ($holiday === null) {
            return redirect()->route('tes.kalender')->with('error', lang('TesJadwal.holidayNotFound'));
        }

        $holidays->delete($id);

        return redirect()->to(url_to('tes.kalender') . '?bulan=' . substr((string) $holiday['date'], 0, 7))
            ->with('message', lang('TesJadwal.holidayDeleted', [TestSchedule::dayLabel((string) $holiday['date'])]));
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    private static function holiday(array $row): array
    {
        return [
            'id'     => (int) $row['id'],
            'date'   => (string) $row['date'],
            'day'    => TestSchedule::dayLabel((string) $row['date']),
            'note'   => (string) ($row['note'] ?? ''),
            'delete' => url_to('tes.kalender.libur.hapus', (int) $row['id']),
        ];
    }
}
