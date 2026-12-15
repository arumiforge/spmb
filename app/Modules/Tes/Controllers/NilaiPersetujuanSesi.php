<?php

declare(strict_types=1);

namespace Modules\Tes\Controllers;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use DomainException;
use Modules\Tes\Libraries\PublishedScores;
use Modules\Tes\Libraries\TestSchedule;
use Modules\Tes\Models\TestComponentModel;
use Modules\Tes\Models\TestResultModel;
use Modules\Tes\Models\TestSessionModel;
use Modules\Tes\Services\Attendance;
use Modules\Tes\Services\ScoreApproval;
use Modules\Tes\Services\ScoreSummary;

/**
 * The scores of one test session for approval (overhaul stage 12, D-123), permission nilai.setujui, React page
 * `Tes/NilaiPersetujuanSesi`: one read-only row per seated child (not cancelled, not deleted) with each active
 * component's value and status, the totals from test_summaries and the committee note.
 *
 * - "Setujui" (POST setujui, `registration_ids[]` or none = every ready row): the draft results of rows that are
 *   complete (a value for every active component);
 * - "Umumkan" (POST umumkan, same input): the approved results of rows whose every active component is approved
 *   or published;
 * - "Buka lagi" (POST buka, `result_id`, `alasan`): one approved or published result back to draft;
 * - the committee note (POST catatan, `registration_id`, `catatan`), never shown to applicants.
 *
 * Writes go through Services\ScoreApproval (versions, audit, summaries) and come back here with a flash message;
 * field errors come back as `errors` (alasan, catatan).
 */
class NilaiPersetujuanSesi extends BaseController
{
    public function show(int $id): ResponseInterface
    {
        $session    = $this->findSession($id);
        $components = $this->components($session);
        $rows       = $this->rows($session, $components);
        $card       = [
            'id'    => $id,
            'label' => (string) ($session['label'] ?? ''),
            'day'   => TestSchedule::dayLabel((string) $session['test_date']),
            'time'  => TestSchedule::timeLabel((string) $session['starts_at'], (string) $session['ends_at']),
            'room'  => (string) $session['room_name'],
        ];
        $name    = $card['label'] !== '' ? $card['label'] : $card['room'];
        $canEdit = auth()->user()?->can('nilai.input') === true;

        return Inertia::render('Tes/NilaiPersetujuanSesi', [
            'title'       => lang('TesNilaiPersetujuan.sessionTitle', [$name]),
            'description' => implode(' · ', array_filter([$card['day'], $card['time'], $card['room']])),
            'breadcrumbs' => [...NilaiPersetujuan::breadcrumbs(true), ['label' => $name]],
            'session'     => $card,
            'components'  => array_map(static fn (array $c): array => [
                'id'     => (int) $c['id'],
                'name'   => (string) $c['name'],
                'kind'   => (string) $c['kind'],
                'weight' => $c['weight'] === null ? null : PublishedScores::number($c['weight']),
            ], $components),
            'rows'   => $rows,
            'counts' => self::counts($rows),
            'links'  => [
                'approve' => url_to('tes.nilai.persetujuan.setujui', $id),
                'publish' => url_to('tes.nilai.persetujuan.umumkan', $id),
                'reopen'  => url_to('tes.nilai.persetujuan.buka', $id),
                'note'    => url_to('tes.nilai.persetujuan.catatan', $id),
                'back'    => url_to('tes.nilai.persetujuan'),
                'entry'   => $canEdit ? site_url('admin/tes/nilai/sesi/' . $id) : null,
            ],
        ], lang: ['TesNilaiPersetujuan', 'Tes', 'Status', 'App']);
    }

    /**
     * POST setujui.
     */
    public function approve(int $id): RedirectResponse
    {
        return $this->bulk($id, 'approve');
    }

    /**
     * POST umumkan.
     */
    public function publish(int $id): RedirectResponse
    {
        return $this->bulk($id, 'publish');
    }

    /**
     * POST buka: result_id, alasan.
     */
    public function reopen(int $id): RedirectResponse
    {
        $session  = $this->findSession($id);
        $resultId = (int) $this->request->getPost('result_id');
        $reason   = trim((string) $this->request->getPost('alasan'));
        $result   = model(TestResultModel::class, false)->find($resultId);

        if ($result === null || ! $this->isSeated($session, (int) $result['registration_id'])) {
            return $this->back($id)->with('error', lang('TesNilaiPersetujuan.notInSession'));
        }

        if (mb_strlen($reason) < ScoreApproval::REASON_MIN || mb_strlen($reason) > ScoreApproval::TEXT_MAX) {
            $key = mb_strlen($reason) > ScoreApproval::TEXT_MAX ? 'reasonTooLong' : 'reasonRequired';

            return $this->back($id)->withInput()->with('errors', ['alasan' => lang('TesNilaiPersetujuan.' . $key)]);
        }

        try {
            (new ScoreApproval())->reopen($resultId, $reason, (int) auth()->id());
        } catch (DomainException $e) {
            return $this->back($id)->with('error', $e->getMessage());
        }

        $component = model(TestComponentModel::class, false)->find((int) $result['component_id']);
        $name      = $this->studentName((int) $result['registration_id']);

        return $this->back($id)->with('message', lang('TesNilaiPersetujuan.reopenDone', [(string) ($component['name'] ?? ''), $name]));
    }

    /**
     * POST catatan: registration_id, catatan (blank removes the note).
     */
    public function note(int $id): RedirectResponse
    {
        $session        = $this->findSession($id);
        $registrationId = (int) $this->request->getPost('registration_id');
        $text           = trim((string) $this->request->getPost('catatan'));

        if (! $this->isSeated($session, $registrationId)) {
            return $this->back($id)->with('error', lang('TesNilaiPersetujuan.notInSession'));
        }

        if (mb_strlen($text) > ScoreApproval::TEXT_MAX) {
            return $this->back($id)->withInput()->with('errors', ['catatan' => lang('TesNilaiPersetujuan.noteTooLong')]);
        }

        try {
            $changed = (new ScoreApproval())->setRecommendation($registrationId, $text, (int) auth()->id());
        } catch (DomainException $e) {
            return $this->back($id)->with('error', $e->getMessage());
        }

        $name = $this->studentName($registrationId);
        $key  = ! $changed ? 'noteUnchanged' : ($text === '' ? 'noteRemoved' : 'noteSaved');

        return $this->back($id)->with('message', lang('TesNilaiPersetujuan.' . $key, [$name]));
    }

    /**
     * Approve or publish the ready rows of the session (all of them, or the chosen `registration_ids[]`).
     *
     * @param 'approve'|'publish' $action
     */
    private function bulk(int $id, string $action): RedirectResponse
    {
        $session    = $this->findSession($id);
        $components = $this->components($session);
        $rows       = $this->rows($session, $components);
        $chosen     = $this->request->getPost('registration_ids');
        $ready      = $action === 'approve' ? 'canApprove' : 'canPublish';
        $byId       = [];

        foreach ($rows as $row) {
            $byId[$row['id']] = $row;
        }

        if (is_array($chosen) && $chosen !== []) {
            $targets = [];

            foreach ($chosen as $value) {
                $registrationId = is_scalar($value) && ctype_digit((string) $value) ? (int) $value : 0;

                if (! isset($byId[$registrationId])) {
                    return $this->back($id)->with('error', lang('TesNilaiPersetujuan.notInSession'));
                }

                if (! $byId[$registrationId][$ready]) {
                    return $this->back($id)->with('error', lang($action === 'approve' ? 'TesNilaiPersetujuan.approveNotReady' : 'TesNilaiPersetujuan.publishNotReady', [$byId[$registrationId]['name']]));
                }

                $targets[$registrationId] = $byId[$registrationId];
            }
        } else {
            $targets = array_filter($byId, static fn (array $row): bool => $row[$ready]);
        }

        if ($targets === []) {
            return $this->back($id)->with('error', lang($action === 'approve' ? 'TesNilaiPersetujuan.approveNone' : 'TesNilaiPersetujuan.publishNone'));
        }

        $status    = $action === 'approve' ? TestResultModel::DRAFT : TestResultModel::APPROVED;
        $resultIds = [];

        foreach ($targets as $row) {
            foreach ($row['cells'] as $cell) {
                if ($cell['resultId'] !== null && $cell['status'] === $status) {
                    $resultIds[] = $cell['resultId'];
                }
            }
        }

        try {
            $service = new ScoreApproval();
            $action === 'approve' ? $service->approve($resultIds, (int) auth()->id()) : $service->publish($resultIds, (int) auth()->id());
        } catch (DomainException $e) {
            return $this->back($id)->with('error', $e->getMessage());
        }

        return $this->back($id)->with('message', lang($action === 'approve' ? 'TesNilaiPersetujuan.approveDone' : 'TesNilaiPersetujuan.publishDone', [count($targets)]));
    }

    /**
     * Active components of the session's academic year, in display order.
     *
     * @param array<string, mixed> $session
     *
     * @return list<array<string, mixed>>
     */
    private function components(array $session): array
    {
        return model(TestComponentModel::class, false)->forYear((int) $session['academic_year_id'], true);
    }

    /**
     * The seated children with their results, totals and what can be done with them.
     *
     * @param array<string, mixed>       $session
     * @param list<array<string, mixed>> $components
     *
     * @return list<array<string, mixed>>
     */
    private function rows(array $session, array $components): array
    {
        $roster  = (new Attendance())->roster((int) $session['id']);
        $ids     = array_map(static fn (array $row): int => (int) $row['registration_id'], $roster);
        $results = model(TestResultModel::class, false)->forRegistrations($ids);
        $stored  = [];

        if ($ids !== []) {
            foreach (db_connect()->table('test_summaries')->whereIn('registration_id', $ids)->get()->getResultArray() as $summary) {
                $stored[(int) $summary['registration_id']] = $summary;
            }
        }

        $out = [];

        foreach ($roster as $entry) {
            $registrationId = (int) $entry['registration_id'];
            $own            = $results[$registrationId] ?? [];
            $computed       = ScoreSummary::compute($components, $own);
            $summary        = $stored[$registrationId] ?? null;
            $cells          = [];
            $complete       = $components !== [];
            $hasDraft       = false;
            $hasApproved    = false;

            foreach ($components as $component) {
                $result      = $own[(int) $component['id']] ?? null;
                $filled      = $result !== null && PublishedScores::hasValue($result);
                $complete    = $complete && $filled;
                $hasDraft    = $hasDraft    || ($result !== null && $result['status'] === TestResultModel::DRAFT);
                $hasApproved = $hasApproved || ($result !== null && $result['status'] === TestResultModel::APPROVED);
                $cells[]     = [
                    'componentId' => (int) $component['id'],
                    'resultId'    => $result === null ? null : (int) $result['id'],
                    'value'       => $filled ? PublishedScores::value($component, $result) : null,
                    'status'      => $result === null ? null : (string) $result['status'],
                    'note'        => $result === null || trim((string) ($result['note'] ?? '')) === '' ? null : (string) $result['note'],
                ];
            }

            $total    = $summary['total'] ?? $computed['total'];
            $weighted = $summary['weighted_total'] ?? $computed['weighted_total'];

            $out[] = [
                'id'             => $registrationId,
                'seat'           => $entry['seat_number'] === null ? null : (int) $entry['seat_number'],
                'number'         => (string) $entry['registration_number'],
                'name'           => (string) $entry['full_name'],
                'className'      => (string) ($entry['class_name'] ?? ''),
                'attendance'     => (string) $entry['status'],
                'cells'          => $cells,
                'complete'       => $complete,
                'status'         => $computed['status'],
                'total'          => $total === null ? null : PublishedScores::number($total),
                'weightedTotal'  => $weighted === null ? null : PublishedScores::number($weighted),
                'recommendation' => $summary === null ? null : $summary['recommendation'],
                'canApprove'     => $complete && $hasDraft,
                'canPublish'     => $computed['status'] === TestResultModel::APPROVED && $hasApproved,
            ];
        }

        return $out;
    }

    /**
     * Tiles above the roster.
     *
     * @param list<array<string, mixed>> $rows
     *
     * @return array{seated: int, complete: int, draft: int, approved: int, published: int, toApprove: int, toPublish: int}
     */
    private static function counts(array $rows): array
    {
        $counts = ['seated' => count($rows), 'complete' => 0, 'draft' => 0, 'approved' => 0, 'published' => 0, 'toApprove' => 0, 'toPublish' => 0];

        foreach ($rows as $row) {
            $counts['complete'] += $row['complete'] ? 1 : 0;
            $counts['toApprove'] += $row['canApprove'] ? 1 : 0;
            $counts['toPublish'] += $row['canPublish'] ? 1 : 0;

            foreach ($row['cells'] as $cell) {
                if ($cell['status'] !== null && isset($counts[$cell['status']])) {
                    $counts[$cell['status']]++;
                }
            }
        }

        return $counts;
    }

    /**
     * Whether the registration is seated in the session (not cancelled, not deleted).
     *
     * @param array<string, mixed> $session
     */
    private function isSeated(array $session, int $registrationId): bool
    {
        if ($registrationId < 1) {
            return false;
        }

        foreach ((new Attendance())->roster((int) $session['id']) as $row) {
            if ((int) $row['registration_id'] === $registrationId) {
                return true;
            }
        }

        return false;
    }

    private function studentName(int $registrationId): string
    {
        return (string) (db_connect()->table('registrations r')->select('s.full_name')->join('students s', 's.id = r.student_id')
            ->where('r.id', $registrationId)->get()->getRowArray()['full_name'] ?? '');
    }

    private function back(int $sessionId): RedirectResponse
    {
        return redirect()->to(url_to('tes.nilai.persetujuan.sesi', $sessionId));
    }

    /**
     * @return array<string, mixed> TestSessionModel::findWithStats() row
     */
    private function findSession(int $id): array
    {
        $session = model(TestSessionModel::class, false)->findWithStats($id);

        if ($session === null) {
            throw PageNotFoundException::forPageNotFound(lang('TesNilaiPersetujuan.sessionNotFound'));
        }

        return $session;
    }
}
