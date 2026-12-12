<?php

declare(strict_types=1);

namespace Modules\Tes\Controllers;

use App\Controllers\BaseController;
use App\Libraries\DataTable\TableParams;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Pendaftaran\Models\ClassTypeModel;
use Modules\Pendaftaran\Models\RegistrationWaveModel;
use Modules\Tes\Libraries\TestSchedule;
use Modules\Tes\Models\TestAssignmentModel;

/**
 * Peserta Tes (React page `Tes/Peserta`, tes.kehadiran): applicants of the current academic year with a seat,
 * their session, room, seat and attendance. The filter "Belum dapat jadwal" lists applicants without a seat
 * instead, so staff can give one. Cancelled and deleted registrations are left out (their seat is free).
 */
class Peserta extends BaseController
{
    /**
     * Values of the `jadwal` filter; without one the page lists seated applicants.
     */
    public const SEAT_FILTER = ['belum', 'semua'];

    public function index(): ResponseInterface
    {
        $current  = model(AcademicYearModel::class, false)->currentOrFail();
        $yearId   = (int) $current['id'];
        $classes  = model(ClassTypeModel::class, false)->orderBy('sort_order', 'ASC')->orderBy('code', 'ASC')->findAll();
        $waves    = model(RegistrationWaveModel::class, false)->forYear($yearId);
        $sessions = db_connect()->table('test_sessions s')
            ->select('s.id, s.test_date, s.starts_at, s.ends_at, s.label, r.name AS room_name')
            ->join('test_rooms r', 'r.id = s.room_id')
            ->where('s.academic_year_id', $yearId)
            ->where('s.deleted_at', null)
            ->orderBy('s.test_date', 'ASC')
            ->orderBy('s.starts_at', 'ASC')
            ->orderBy('r.sort_order', 'ASC')
            ->orderBy('s.id', 'ASC')
            ->get()
            ->getResultArray();
        $dates = array_values(array_unique(array_column($sessions, 'test_date')));

        $table = TableParams::make()
            ->sortable([
                'nomor'  => 'ap.registration_number',
                'nama'   => 'st.full_name',
                'jadwal' => 's.test_date, s.starts_at, r.sort_order, a.seat_number',
                'kursi'  => 'a.seat_number',
            ], default: 'jadwal')
            ->searchable(['ap.registration_number', 'st.full_name'])
            ->filter('jadwal', static function (BaseBuilder $query, string $value): void {
                if ($value === 'belum') {
                    $query->where('a.id', null);
                }
            }, self::SEAT_FILTER)
            ->filter('sesi', 'a.session_id', self::idMap($sessions))
            ->filter('tanggal', 's.test_date', $dates)
            ->filter('gelombang', 'ap.wave_id', self::idMap($waves))
            ->filter('kelas', 'ap.class_type_id', self::idMap($classes))
            ->filter('kehadiran', 'a.status', TestAssignmentModel::STATUSES)
            ->tiebreaker('ap.id')
            ->fromRequest($this->request);

        $user           = auth()->user();
        $canView        = $user->can('pendaftar.view');
        $canSchedule    = $user->can('tes.atur');
        $sessionOptions = array_map(static fn (array $s): array => [
            'value' => (string) $s['id'],
            'label' => TestSchedule::sessionLabel($s) . (trim((string) $s['label']) === '' ? '' : ' · ' . $s['label']),
        ], $sessions);

        return Inertia::render('Tes/Peserta', [
            'title'       => lang('TesPenjadwalan.participantsTitle'),
            'description' => lang('TesPenjadwalan.participantsIntro', [$current['code']]),
            'breadcrumbs' => [
                ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
                ['label' => lang('Tes.breadcrumb')],
                ['label' => lang('TesPenjadwalan.participantsTitle')],
            ],
            'participants' => static function () use ($table, $yearId, $canView): array {
                $builder = db_connect()->table('registrations ap')
                    ->select('ap.id, ap.registration_number, ap.test_status, st.full_name, c.name AS class_name, w.name AS wave_name')
                    ->select('a.id AS assignment_id, a.seat_number, a.status AS attendance, s.id AS session_id, s.test_date, s.starts_at, s.ends_at, s.label AS session_label, r.name AS room_name, r.location AS room_location')
                    ->join('students st', 'st.id = ap.student_id')
                    ->join('class_types c', 'c.id = ap.class_type_id')
                    ->join('registration_waves w', 'w.id = ap.wave_id')
                    ->join('test_assignments a', 'a.registration_id = ap.id', 'left')
                    ->join('test_sessions s', 's.id = a.session_id', 'left')
                    ->join('test_rooms r', 'r.id = s.room_id', 'left')
                    ->where('ap.academic_year_id', $yearId)
                    ->where('ap.deleted_at', null)
                    ->where('ap.status <>', 'cancelled');

                if (! isset($table->filters()['jadwal'])) {
                    $builder->where('a.id IS NOT NULL', null, false);
                }

                return $table->paginate($builder, static fn (array $row): array => self::row($row, $canView));
            },
            'filters' => [
                'sessions' => $sessionOptions,
                'dates'    => array_map(static fn (string $d): array => ['value' => $d, 'label' => TestSchedule::dayLabel($d)], $dates),
                'waves'    => array_map(static fn (array $w): array => ['value' => (string) $w['id'], 'label' => (string) $w['name']], $waves),
                'classes'  => array_map(static fn (array $c): array => ['value' => (string) $c['id'], 'label' => (string) $c['name']], $classes),
            ],
            'links' => [
                'allocation' => $canSchedule ? url_to('tes.penjadwalan') : null,
                'log'        => url_to('tes.riwayat-jadwal'),
            ],
        ], lang: ['TesPenjadwalan', 'Tes', 'Status', 'App']);
    }

    /**
     * One table row: the applicant, their seat (or null) and the links the user may follow.
     *
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    private static function row(array $row, bool $canView): array
    {
        $id = (int) $row['id'];

        return [
            'id'        => $id,
            'number'    => (string) $row['registration_number'],
            'name'      => (string) $row['full_name'],
            'className' => (string) $row['class_name'],
            'waveName'  => (string) $row['wave_name'],
            'seat'      => $row['assignment_id'] === null ? null : [
                'day'          => TestSchedule::dayLabel((string) $row['test_date']),
                'time'         => TestSchedule::timeLabel((string) $row['starts_at'], (string) $row['ends_at']),
                'sessionLabel' => trim((string) $row['session_label']) === '' ? null : (string) $row['session_label'],
                'room'         => (string) $row['room_name'],
                'number'       => $row['seat_number'] === null ? null : (int) $row['seat_number'],
                'attendance'   => (string) $row['attendance'],
            ],
            'links' => [
                'detail'   => $canView ? url_to('pendaftar.detail', $id) : null,
                'schedule' => url_to('tes.jadwal-pendaftar', $id),
            ],
        ];
    }

    /**
     * Filter values for rows with an id: "12" => 12.
     *
     * @param list<array<string, mixed>> $rows
     *
     * @return array<string, int>
     */
    private static function idMap(array $rows): array
    {
        $out = [];

        foreach ($rows as $row) {
            $out[(string) $row['id']] = (int) $row['id'];
        }

        return $out;
    }
}
