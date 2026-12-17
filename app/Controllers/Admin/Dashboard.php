<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Controllers\Errors;
use App\Libraries\Inertia\Inertia;
use App\Libraries\SetupChecklist;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Shield\Entities\User;
use Modules\Analitik\Libraries\VisitStats;
use Modules\DaftarUlang\Services\ReregistrationStats;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Pendaftaran\Models\RegistrationWaveModel;
use Modules\Pendaftaran\Services\RegistrationStats;
use Modules\Pendaftaran\Services\WaveResolver;
use Modules\Tes\Models\TestSessionModel;

/**
 * Dashboard home (React page `App/Dashboard`, overhaul stage 8). Every block depends on the user's
 * permissions and the modules switched on, so each role sees its own home (D-130): registration counts
 * (per wave, class and status area) for people who read registrations, the upload queue for people who
 * check documents, today's test sessions for test staff, website visitors (Analitik) and "Persiapan
 * sistem" (D-099) for the people who set the system up. The PHP panel slot "dashboard" is gone.
 */
class Dashboard extends BaseController
{
    public function index(): ResponseInterface
    {
        $user    = auth()->user();
        $modules = service('modules');
        $groups  = config('AuthGroups')->groups;

        return Inertia::render('App/Dashboard', [
            'title'       => lang('App.dashboard'),
            'breadcrumbs' => [['label' => lang('App.dashboard')]],
            'greeting'    => lang('Dasbor.greeting', [$user->full_name ?: $user->username]),
            'roles'       => array_map(static fn (string $group): string => $groups[$group]['title'] ?? $group, $user->getGroups() ?? []),
            'twoFactor'   => [
                'on'  => service('twoFactor')->isEnabled((int) $user->id),
                'url' => url_to('profil.dua-langkah'),
            ],
            'registrations' => $modules->isEnabled('Pendaftaran') && ($user->can('pendaftar.view') || $user->can('laporan.view'))
                ? fn (): array => $this->registrations($user)
                : null,
            'queue'    => $modules->isEnabled('Berkas') && $user->can('pendaftar.verifikasi') ? fn (): array => $this->queue() : null,
            'sessions' => $modules->isEnabled('Tes') && ($user->can('tes.kehadiran') || $user->can('tes.atur')) ? fn (): array => $this->sessions($user) : null,
            'visitors' => $modules->isEnabled('Analitik') && $user->can('analitik.view') ? static function (): array {
                $stats  = new VisitStats();
                $totals = $stats->totals();

                return [
                    'today' => (int) $totals['today']['visitors'],
                    'week'  => (int) $totals['week']['visitors'],
                    'days'  => array_map(static fn (array $d): int => (int) $d['visitors'], $stats->daily(14)),
                    'url'   => site_url('admin/pengunjung'),
                ];
            } : null,
            // Stage 15 (D-160): re-registration counts of the current year for staff who see or process it.
            'reregistration' => $modules->isEnabled('DaftarUlang') && ($user->can('daftar-ulang.view') || $user->can('daftar-ulang.proses'))
                ? static fn (): array => ReregistrationStats::dashboard($user)
                : null,
            'setup' => $user->can('pengaturan.sekolah') || $user->can('sistem.server') ? static function () use ($user): array {
                $steps = (new SetupChecklist())->steps($user);

                return [
                    'steps' => array_map(static fn (array $s): array => [
                        'key' => $s['key'], 'group' => $s['group'], 'title' => $s['title'], 'hint' => $s['hint'],
                        'url' => site_url($s['url']), 'done' => $s['done'], 'required' => $s['required'],
                    ], $steps),
                    'progress' => SetupChecklist::progress($steps),
                ];
            } : null,
            'links' => ['guide' => site_url('admin/panduan')],
        ], lang: ['Dasbor', 'Analitik', 'Status', 'App']);
    }

    /**
     * Shown when a page needs a permission the user does not have: the React error page with status 403.
     */
    public function denied(): ResponseInterface
    {
        return Errors::inertia(403);
    }

    /**
     * @return array<string, mixed>
     */
    private function registrations(User $user): array
    {
        $stats     = new RegistrationStats();
        $summary   = $stats->summary();
        $breakdown = $stats->breakdown();
        $list      = $user->can('pendaftar.view') ? site_url('admin/pendaftar') : null;
        $filtered  = static fn (string $key, string $value): ?string => $list === null ? null : $list . '?' . http_build_query(['filter' => [$key => $value]]);
        $year      = model(AcademicYearModel::class, false)->current();
        $waves     = [];

        if ($year !== null) {
            $resolver = new WaveResolver();
            $counts   = array_column($summary['waves'], 'count', 'name');

            foreach (model(RegistrationWaveModel::class, false)->forYear((int) $year['id']) as $wave) {
                $status  = $resolver->status($wave);
                $waves[] = [
                    'id'          => (int) $wave['id'],
                    'name'        => (string) $wave['name'],
                    'dates'       => tanggal_indo(substr((string) $wave['opens_at'], 0, 10)) . ' – ' . tanggal_indo(substr((string) $wave['closes_at'], 0, 10)),
                    'status'      => $status,
                    'statusLabel' => lang('Pendaftaran.waveStatus.' . $status),
                    'quota'       => $wave['quota'] === null ? null : (int) $wave['quota'],
                    'count'       => (int) ($counts[(string) $wave['name']] ?? 0),
                    'url'         => $filtered('gelombang', (string) $wave['id']),
                ];
            }
        }

        $area = static fn (string $group, string $filter, array $counts): array => array_map(
            static fn (string $value, int $count): array => [
                'value' => $value,
                'label' => lang('Status.' . $group . '.' . $value),
                'count' => $count,
                'url'   => $filtered($filter, $value),
            ],
            array_keys($counts),
            $counts,
        );

        $areas = [
            ['key' => 'status', 'group' => 'applicant', 'items' => $area('applicant', 'status', $breakdown['status'])],
        ];

        if (service('modules')->isEnabled('Berkas')) {
            $areas[] = ['key' => 'documents', 'group' => 'documents', 'items' => $area('documents', 'berkas', $breakdown['documents'])];
        }

        if (service('modules')->isEnabled('Tes')) {
            $areas[] = ['key' => 'test', 'group' => 'test', 'items' => $area('test', 'tes', $breakdown['test'])];
        }

        return [
            'year'       => $summary['year'],
            'total'      => $summary['total'],
            'today'      => $summary['today'],
            'online'     => $summary['online'],
            'offline'    => $summary['offline'],
            'complete'   => $summary['complete'],
            'duplicates' => $summary['duplicates'],
            'waves'      => $waves,
            'classes'    => array_map(static fn (array $c): array => $c + ['url' => $filtered('kelas', (string) $c['id'])], $breakdown['classes']),
            'areas'      => $areas,
            'links'      => [
                'list'       => $list,
                'complete'   => $filtered('berkas', 'complete'),
                'duplicates' => $filtered('ganda', '1'),
                'create'     => $user->can('pendaftar.create') ? url_to('pendaftar.tambah') : null,
            ],
        ];
    }

    /**
     * Uploads of the current year waiting for the committee's check.
     *
     * @return array{waiting: int, url: string}
     */
    private function queue(): array
    {
        // The year first: another query between table() and where() would reset the builder's aliases.
        $yearId  = (int) (model(AcademicYearModel::class, false)->current()['id'] ?? 0);
        $waiting = db_connect()->table('registrations r')
            ->join('student_documents d', 'd.registration_id = r.id')
            ->where('r.academic_year_id', $yearId)
            ->where('r.deleted_at', null)
            ->where('r.status !=', 'cancelled')
            ->where('d.status', 'diunggah')
            ->countAllResults();

        return ['waiting' => $waiting, 'url' => url_to('berkas.antrean')];
    }

    /**
     * Today's test sessions of the current year with their seats and attendance.
     *
     * @return array{date: string, items: list<array<string, mixed>>, url: string|null}
     */
    private function sessions(User $user): array
    {
        $today = date('Y-m-d');
        $items = [];

        foreach (model(TestSessionModel::class, false)->withStats(['date' => $today, 'active' => true]) as $row) {
            $items[] = [
                'id'      => (int) $row['id'],
                'time'    => substr((string) $row['starts_at'], 0, 5) . '–' . substr((string) $row['ends_at'], 0, 5),
                'label'   => (string) ($row['label'] ?? ''),
                'room'    => (string) $row['room_name'],
                'filled'  => $row['filled'],
                'quota'   => (int) $row['quota'],
                'present' => $row['present'],
                'absent'  => $row['absent'],
                'pending' => $row['pending'],
                'url'     => $user->can('tes.kehadiran') ? url_to('tes.kehadiran.sesi', $row['id']) : null,
            ];
        }

        return [
            'date'  => tanggal_indo($today),
            'items' => $items,
            'url'   => $user->can('tes.atur') ? url_to('tes.sesi') : null,
        ];
    }
}
