<?php

declare(strict_types=1);

namespace Modules\DaftarUlang\Libraries\Tabs;

use CodeIgniter\Shield\Entities\User;
use Modules\DaftarUlang\Libraries\Eligibility;
use Modules\DaftarUlang\Libraries\WorkspaceTab;
use Modules\DaftarUlang\Models\InterviewGuardianModel;
use Modules\DaftarUlang\Models\InterviewModel;
use Modules\DaftarUlang\Services\IncomeRules;
use Modules\DaftarUlang\Services\InterviewLists;
use Modules\DaftarUlang\Services\InterviewService;

/**
 * Interview tab of the workspace (D-126, D-161), visible only with wawancara.view or wawancara.edit (granted per
 * user, in no role; Super Admin needs the grant too). Read-only with view only. One section per guardian of the
 * student with the saved answers (draft or finished), the list options, and the tab's texts (`text`, from
 * Language/id/Wawancara.php, so the tab does not depend on the language groups the workspace page loads). The
 * header status (interview_status) is shown to everyone who opens the workspace, never any answer.
 */
final class InterviewTab implements WorkspaceTab
{
    public function key(): string
    {
        return 'wawancara';
    }

    public function component(): string
    {
        return 'wawancara';
    }

    public function label(): string
    {
        return lang('Wawancara.tab.label');
    }

    public function order(): int
    {
        return 30;
    }

    public function visible(User $user): bool
    {
        return service('modules')->isEnabled('DaftarUlang') && ($user->can('wawancara.view') || $user->can('wawancara.edit'));
    }

    public function status(array $registration): ?array
    {
        return ['label' => lang('Wawancara.tab.label'), 'group' => 'interview', 'status' => (string) ($registration['interview_status'] ?? 'belum')];
    }

    public function props(array $registration, User $user): array
    {
        // Defence in depth: answers only ever leave the server for a user with the interview permission.
        if (! $this->visible($user)) {
            return [];
        }

        $id        = (int) $registration['id'];
        $row       = InterviewService::registration($id) ?? $registration;
        $status    = (string) ($row['interview_status'] ?? 'belum');
        $interview = model(InterviewModel::class, false)->forRegistration($id);
        $answers   = $interview === null ? [] : model(InterviewGuardianModel::class, false)->forInterview((int) $interview['id']);
        $guardians = isset($row['student_id']) ? InterviewService::guardians((int) $row['student_id']) : [];
        $keep      = static fn (string $column): array => array_values(array_filter(array_map(static fn (array $a): int => (int) ($a[$column] ?? 0), $answers)));
        $canEdit   = $user->can('wawancara.edit');
        $eligible  = Eligibility::allows($row);

        return [
            'status'    => $status,
            'editable'  => $canEdit && $eligible && $status !== 'selesai',
            'canReopen' => $canEdit && $eligible && $status === 'selesai',
            'readOnly'  => ! $canEdit,
            'eligible'  => $eligible,
            'interview' => [
                'interviewer'     => self::userName($interview['interviewer_id'] ?? null),
                'startedAt'       => empty($interview['started_at']) ? null : tanggal_indo((string) $interview['started_at'], true),
                'finishedAt'      => empty($interview['finished_at']) ? null : tanggal_indo((string) $interview['finished_at'], true),
                'notes'           => (string) ($interview['notes'] ?? ''),
                'exceptionReason' => (string) ($interview['exception_reason'] ?? ''),
            ],
            'guardians' => array_map(static fn (array $guardian): array => [
                'id'       => (int) $guardian['id'],
                'relation' => (string) $guardian['relation'],
                'name'     => (string) ($guardian['name'] ?? ''),
                'kin'      => (string) ($guardian['guardian_relation'] ?? ''),
                'alive'    => $guardian['is_alive'] === null ? null : (int) $guardian['is_alive'] === 1,
                'answers'  => self::answers($answers[(int) $guardian['id']] ?? null, $guardian),
            ], $guardians),
            'options' => [
                'occupations'     => InterviewLists::options('pekerjaan', $keep('occupation_id')),
                'educationLevels' => InterviewLists::options('pendidikan', $keep('education_level_id')),
                'incomeBands'     => InterviewLists::options('penghasilan', $keep('income_band_id')),
                'incomeStatuses'  => InterviewGuardianModel::INCOME_STATUSES,
            ],
            'limits' => [
                'otherMax'      => InterviewService::OTHER_MAX,
                'dependantsMax' => InterviewService::DEPENDANTS_MAX,
                'notesMax'      => InterviewService::NOTES_MAX,
                'reasonMin'     => InterviewService::REASON_MIN,
                'reasonMax'     => InterviewService::REASON_MAX,
                'amountMax'     => IncomeRules::AMOUNT_MAX,
            ],
            'links' => [
                'save'   => site_url("admin/daftar-ulang/{$id}/wawancara"),
                'finish' => site_url("admin/daftar-ulang/{$id}/wawancara/selesai"),
                'reopen' => site_url("admin/daftar-ulang/{$id}/wawancara/buka"),
            ],
            'text' => [
                'tab'    => lang('Wawancara.tab'),
                'error'  => lang('Wawancara.error'),
                'status' => lang('Status.interview'),
            ],
        ];
    }

    public function blockers(array $registration): array
    {
        return in_array($registration['interview_status'] ?? 'belum', ['selesai', 'pengecualian_disetujui'], true)
            ? []
            : ['Wawancara orang tua belum selesai.'];
    }

    /**
     * Saved answers in the form's shape; an empty form for a guardian without answers ("not applicable" preset
     * for one who has died).
     *
     * @param array<string, mixed>|null $answer
     * @param array<string, mixed>      $guardian
     *
     * @return array<string, string>
     */
    private static function answers(?array $answer, array $guardian): array
    {
        if ($answer === null) {
            return [
                'occupation'       => '',
                'occupationOther'  => '',
                'educationLevelId' => '',
                'incomeStatus'     => $guardian['is_alive'] !== null && (int) $guardian['is_alive'] === 0 ? 'not_applicable' : '',
                'incomeMode'       => 'amount',
                'incomeAmount'     => '',
                'incomeBandId'     => '',
                'dependants'       => '',
            ];
        }

        $other = (string) ($answer['occupation_other'] ?? '');

        return [
            'occupation'       => $answer['occupation_id'] !== null ? (string) $answer['occupation_id'] : ($other !== '' ? InterviewService::OTHER : ''),
            'occupationOther'  => $other,
            'educationLevelId' => $answer['education_level_id'] === null ? '' : (string) $answer['education_level_id'],
            'incomeStatus'     => (string) $answer['income_status'],
            'incomeMode'       => $answer['income_band_id'] !== null ? 'band' : 'amount',
            'incomeAmount'     => InterviewLists::plainAmount($answer['income_amount']),
            'incomeBandId'     => $answer['income_band_id'] === null ? '' : (string) $answer['income_band_id'],
            'dependants'       => $answer['dependants'] === null ? '' : (string) $answer['dependants'],
        ];
    }

    private static function userName(mixed $id): ?string
    {
        if ($id === null || $id === '') {
            return null;
        }

        $row = db_connect()->table('users')->select('username, full_name')->where('id', (int) $id)->get()->getRowArray();

        return $row === null ? null : (string) (($row['full_name'] ?? '') !== '' ? $row['full_name'] : $row['username']);
    }
}
