<?php

declare(strict_types=1);

namespace Modules\Tes\Controllers;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use DomainException;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Tes\Libraries\TestSchedule;
use Modules\Tes\Models\TestComponentModel;
use Modules\Tes\Models\TestResultModel;
use Modules\Tes\Models\TestResultVersionModel;
use Modules\Tes\Models\TestSessionModel;
use Modules\Tes\Services\Attendance;
use Modules\Tes\Services\ScoreEntry;

/**
 * One session's score sheet (D-123, overhaul stage 12), permission nilai.input, React page `Tes/NilaiSesi`: a row
 * per seated participant (not cancelled or deleted), a column per active component of the session's year in
 * order, and a note per participant. Only participants recorded present or finished can get values; approved
 * and published results are read only. "Simpan draf" posts the changed values to `simpan`
 * (Services\ScoreEntry, all or nothing; errors per box as `rows.<reg>.<comp>`). `riwayat/<result id>` answers
 * the versions of one result as JSON for the "Riwayat" popover.
 */
class NilaiSesi extends BaseController
{
    /**
     * GET admin/tes/nilai/sesi/{id}.
     */
    public function show(int $id): ResponseInterface
    {
        $session    = $this->findSession($id);
        $yearId     = (int) $session['academic_year_id'];
        $components = model(TestComponentModel::class, false)->forYear($yearId, true);
        $roster     = (new Attendance())->roster($id);
        $results    = model(TestResultModel::class, false)->forRegistrations(array_map('intval', array_column($roster, 'registration_id')));
        $editable   = $yearId === model(AcademicYearModel::class, false)->currentId();
        $name       = (string) ($session['label'] ?? '') !== '' ? (string) $session['label'] : (string) $session['room_name'];
        $rows       = array_map(fn (array $seat): array => $this->row($seat, $components, $results[(int) $seat['registration_id']] ?? []), $roster);

        return Inertia::render('Tes/NilaiSesi', [
            'title'       => lang('TesNilai.sheetTitle', [$name]),
            'description' => implode(' · ', array_filter([
                TestSchedule::dayLabel((string) $session['test_date']),
                TestSchedule::timeLabel((string) $session['starts_at'], (string) $session['ends_at']),
                (string) $session['room_name'],
            ])),
            'breadcrumbs' => [...Nilai::breadcrumbs(true), ['label' => $name]],
            'session'     => [
                'id'       => $id,
                'label'    => (string) ($session['label'] ?? ''),
                'day'      => TestSchedule::dayLabel((string) $session['test_date']),
                'time'     => TestSchedule::timeLabel((string) $session['starts_at'], (string) $session['ends_at']),
                'room'     => (string) $session['room_name'],
                'editable' => $editable,
            ],
            'components' => array_map(static fn (array $c): array => [
                'id'      => (int) $c['id'],
                'code'    => (string) $c['code'],
                'name'    => (string) $c['name'],
                'kind'    => (string) $c['kind'],
                'min'     => TestComponentModel::plain($c['min_score']),
                'max'     => TestComponentModel::plain($c['max_score']),
                'options' => $c['grade_options'],
            ], $components),
            'rows'   => $rows,
            'counts' => [
                'seated'   => count($rows),
                'eligible' => count(array_filter($rows, static fn (array $row): bool => $row['canEnter'])),
                'complete' => count(array_filter($rows, static fn (array $row): bool => $row['complete'])),
            ],
            'limits' => ['noteMax' => ScoreEntry::NOTE_MAX],
            'links'  => [
                'save'       => url_to('tes.nilai.simpan', $id),
                'back'       => url_to('tes.nilai'),
                'history'    => site_url('admin/tes/nilai/riwayat'),
                'components' => auth()->user()?->can('nilai.atur') === true ? url_to('tes.nilai.komponen') : null,
            ],
        ], lang: ['TesNilai', 'Status', 'App']);
    }

    /**
     * POST admin/tes/nilai/sesi/{id}/simpan: rows[<registration id>][<component id>] = value (or [score]/[grade]),
     * rows[<registration id>][note] = text. Saved all at once or not at all.
     */
    public function save(int $id): RedirectResponse
    {
        $this->findSession($id);
        $rows = $this->request->getPost('rows');

        if (! is_array($rows) || $rows === []) {
            return $this->back($id)->with('message', lang('TesNilai.nothingToSave'));
        }

        try {
            $result = (new ScoreEntry())->saveDrafts($id, $rows, (int) auth()->id());
        } catch (DomainException $e) {
            return $this->back($id)->with('error', $e->getMessage());
        }

        if ($result['errors'] !== []) {
            return $this->back($id)->with('errors', $result['errors'])->with('error', lang('TesNilai.saveFailed'));
        }

        $message = match (true) {
            $result['saved'] > 0 => lang('TesNilai.savedDrafts', [$result['saved']]),
            $result['notes'] > 0 => lang('TesNilai.savedNotes'),
            default              => lang('TesNilai.savedNothing'),
        };

        return $this->back($id)->with('message', $message);
    }

    /**
     * GET admin/tes/nilai/riwayat/{result id}: the versions of one result, newest first (JSON).
     */
    public function history(int $resultId): ResponseInterface
    {
        $result = model(TestResultModel::class, false)->find($resultId);

        if ($result === null) {
            return $this->response->setStatusCode(404)->setJSON(['message' => lang('TesNilai.resultNotFound')]);
        }

        $component = TestComponentModel::decode((array) model(TestComponentModel::class, false)->find((int) $result['component_id']));

        $versions = array_map(static fn (array $row): array => [
            'version' => (int) $row['version'],
            'value'   => $row['score'] === null && $row['grade'] === null ? null : ScoreEntry::display($component, $row),
            'status'  => (string) $row['status'],
            'note'    => (string) ($row['note'] ?? ''),
            'reason'  => (string) ($row['reason'] ?? ''),
            'by'      => (string) ($row['staff_name'] ?? ''),
            'at'      => $row['created_at'] === null ? '' : tanggal_indo((string) $row['created_at'], true),
        ], model(TestResultVersionModel::class, false)->forResult($resultId));

        return $this->response->setHeader('Cache-Control', 'private, no-store')->setJSON(['versions' => $versions]);
    }

    /**
     * One participant's row.
     *
     * @param array<string, mixed>             $seat       Attendance::roster() row
     * @param list<array<string, mixed>>       $components active components
     * @param array<int, array<string, mixed>> $results    the participant's results by component id
     *
     * @return array<string, mixed>
     */
    private function row(array $seat, array $components, array $results): array
    {
        $cells    = [];
        $complete = $components !== [];

        foreach ($components as $component) {
            $result = $results[(int) $component['id']] ?? null;
            $value  = $result === null ? '' : ($component['kind'] === TestComponentModel::SCORE
                ? TestComponentModel::plain($result['score'])
                : (string) ($result['grade'] ?? ''));

            if ($value === '') {
                $complete = false;
            }

            $cells[(string) $component['id']] = [
                'resultId' => $result === null ? null : (int) $result['id'],
                'value'    => $value,
                'status'   => $result === null ? null : (string) $result['status'],
                'version'  => $result === null ? 0 : (int) $result['version'],
            ];
        }

        return [
            'id'         => (int) $seat['registration_id'],
            'seat'       => $seat['seat_number'] === null ? null : (int) $seat['seat_number'],
            'number'     => (string) $seat['registration_number'],
            'name'       => (string) $seat['full_name'],
            'attendance' => (string) $seat['status'],
            'canEnter'   => in_array((string) $seat['status'], ScoreEntry::ENTERABLE, true),
            'note'       => ScoreEntry::noteOf($results),
            'noteLocked' => array_filter($results, static fn (array $r): bool => $r['status'] !== TestResultModel::DRAFT) !== [],
            'complete'   => $complete,
            'cells'      => (object) $cells,
        ];
    }

    private function back(int $id): RedirectResponse
    {
        return redirect()->to(url_to('tes.nilai.sesi', $id));
    }

    /**
     * @return array<string, mixed> TestSessionModel::findWithStats() row
     */
    private function findSession(int $id): array
    {
        $session = model(TestSessionModel::class, false)->findWithStats($id);

        if ($session === null) {
            throw PageNotFoundException::forPageNotFound(lang('TesNilai.sessionNotFound'));
        }

        return $session;
    }
}
