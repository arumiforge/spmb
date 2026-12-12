<?php

declare(strict_types=1);

namespace Modules\Tes\Controllers;

use App\Controllers\BaseController;
use App\Libraries\DataTable\TableParams;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Tes\Libraries\TestSchedule;
use Modules\Tes\Models\TestScheduleChangeModel;
use Modules\Tes\Services\Scheduler;

/**
 * Schedule change log (FR-TEST-04, tes.kehadiran), React page `Tes/RiwayatJadwal`: when, applicant,
 * from → to, reason and who; newest first. Search (number, name), filter `jenis` and the date range
 * `dari`/`sampai` (Y-m-d, kept outside the table parameters because they are free dates).
 */
class RiwayatJadwal extends BaseController
{
    public function index(): ResponseInterface
    {
        $range = [
            'dari'   => Scheduler::validDate((string) $this->request->getGet('dari')) ?? '',
            'sampai' => Scheduler::validDate((string) $this->request->getGet('sampai')) ?? '',
        ];
        $table = TableParams::make()
            ->sortable(['waktu' => 'test_schedule_changes.created_at'], default: '-waktu')
            ->searchable(['ap.registration_number', 'st.full_name'])
            ->filter('jenis', 'test_schedule_changes.kind', TestScheduleChangeModel::KINDS)
            ->tiebreaker('test_schedule_changes.id')
            ->fromRequest($this->request);
        $canView = auth()->user()->can('pendaftar.view');

        return Inertia::render('Tes/RiwayatJadwal', [
            'title'       => lang('TesPenjadwalan.logTitle'),
            'description' => lang('TesPenjadwalan.logIntro'),
            'breadcrumbs' => [
                ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
                ['label' => lang('Tes.breadcrumb')],
                ['label' => lang('TesPenjadwalan.logTitle')],
            ],
            'changes' => static function () use ($table, $range, $canView): array {
                $model = model(TestScheduleChangeModel::class)->withDetails(['from' => $range['dari'], 'to' => $range['sampai']]);

                return $table->paginate($model, static fn (array $row): array => self::changeRow($row, $canView));
            },
            'range' => $range,
            'kinds' => array_map(static fn (string $k): array => ['value' => $k, 'label' => lang('Tes.change.' . $k)], TestScheduleChangeModel::KINDS),
        ], lang: ['TesPenjadwalan', 'Tes', 'App']);
    }

    /**
     * One change for the React pages (this log and the applicant's schedule page), from a
     * TestScheduleChangeModel::withDetails() row.
     *
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function changeRow(array $row, bool $canViewRegistration): array
    {
        $id = (int) $row['registration_id'];

        return [
            'id'        => (int) $row['id'],
            'at'        => tanggal_indo((string) $row['created_at'], true),
            'day'       => tanggal_indo((string) $row['created_at']),
            'time'      => date('H.i', (int) strtotime((string) $row['created_at'])) . ' ' . setting('School.timezoneLabel'),
            'kind'      => (string) $row['kind'],
            'kindLabel' => lang('Tes.change.' . $row['kind']),
            'applicant' => [
                'id'       => $id,
                'number'   => (string) $row['registration_number'],
                'name'     => (string) $row['full_name'],
                'url'      => $canViewRegistration ? url_to('pendaftar.detail', $id) : null,
                'schedule' => url_to('tes.jadwal-pendaftar', $id),
            ],
            'from'   => self::side($row, 'from'),
            'to'     => self::side($row, 'to'),
            'reason' => trim((string) $row['reason']) === '' ? null : (string) $row['reason'],
            'by'     => $row['changed_by'] === null ? lang('Tes.system') : (string) ($row['staff_name'] ?? lang('Tes.system')),
        ];
    }

    /**
     * "Sabtu, 12 Juni 2027 · 07.30–09.30 WIB · Ruang 1" of one side of a change, "(sesi dihapus)" when the
     * session is gone, or null when there is no session on that side.
     *
     * @param array<string, mixed> $row
     */
    private static function side(array $row, string $side): ?string
    {
        if ($row[$side . '_session_id'] === null) {
            return null;
        }

        if ($row[$side . '_date'] === null) {
            return lang('TesPenjadwalan.deletedSession');
        }

        return TestSchedule::sessionLabel([
            'test_date' => $row[$side . '_date'],
            'starts_at' => $row[$side . '_start'],
            'ends_at'   => $row[$side . '_end'],
            'room_name' => $row[$side . '_room'],
        ]);
    }
}
