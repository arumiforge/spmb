<?php

declare(strict_types=1);

namespace Modules\DaftarUlang\Services;

use CodeIgniter\Shield\Entities\User;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Pendaftaran\Services\RegistrationStatus;

/**
 * Counts of re-registration (overhaul stage 15, D-160) over the eligible children of one academic year: how many
 * there are, how many per re-registration status and how many finished the interview. Shown above Data Daftar
 * Ulang and as the "Daftar Ulang" card of the dashboard home. Interview status only, never answers (D-126).
 */
final class ReregistrationStats
{
    public function __construct(private readonly ReregistrationList $list)
    {
    }

    /**
     * @return array{total: int, statuses: array<string, int>, interviewDone: int}
     */
    public function counts(): array
    {
        $select = 'COUNT(*) AS total';

        foreach (RegistrationStatus::AREAS['reregistration_status'] as $status) {
            $select .= ", COALESCE(SUM(r.reregistration_status = '{$status}'), 0) AS s_{$status}";
        }

        $select .= ", COALESCE(SUM(r.interview_status = 'selesai'), 0) AS interview_done";
        $row = $this->list->builder($select)->get()->getRowArray() ?? [];

        $statuses = [];

        foreach (RegistrationStatus::AREAS['reregistration_status'] as $status) {
            $statuses[$status] = (int) ($row['s_' . $status] ?? 0);
        }

        return [
            'total'         => (int) ($row['total'] ?? 0),
            'statuses'      => $statuses,
            'interviewDone' => (int) ($row['interview_done'] ?? 0),
        ];
    }

    /**
     * The dashboard card for a user with daftar-ulang.view or daftar-ulang.proses: the current year's counts,
     * each status linking to the filtered list (with view), and links to the list and the lookup page (proses).
     *
     * @return array{year: string|null, total: int, interviewDone: int, statuses: list<array{value: string, label: string, count: int, url: string|null}>, links: array{list: string|null, lookup: string|null}}
     */
    public static function dashboard(User $user): array
    {
        $year   = model(AcademicYearModel::class, false)->current();
        $counts = (new self(new ReregistrationList((int) ($year['id'] ?? 0))))->counts();
        $list   = $user->can('daftar-ulang.view') ? url_to('daftar-ulang.data') : null;

        return [
            'year'          => $year === null ? null : (string) $year['code'],
            'total'         => $counts['total'],
            'interviewDone' => $counts['interviewDone'],
            'statuses'      => array_map(static fn (string $status, int $count): array => [
                'value' => $status,
                'label' => lang('Status.reregistration.' . $status),
                'count' => $count,
                'url'   => $list === null ? null : $list . '?' . http_build_query(['filter' => ['status' => $status]]),
            ], array_keys($counts['statuses']), $counts['statuses']),
            'links' => [
                'list'   => $list,
                'lookup' => $user->can('daftar-ulang.proses') ? site_url('admin/daftar-ulang') : null,
            ],
        ];
    }
}
