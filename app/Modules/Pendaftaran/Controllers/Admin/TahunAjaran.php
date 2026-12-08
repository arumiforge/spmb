<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Pendaftaran\Controllers\Admin\Concerns\SettingsPage;
use Modules\Pendaftaran\Models\AcademicYearModel;

/**
 * Academic years (D-133): list, add, change, make one the current year (exactly one, in a transaction)
 * and delete a year nothing uses yet. The table is the source of truth; the old setting
 * Pendaftaran.academicYear is not read or written any more. React page `Pendaftaran/Pengaturan/TahunAjaran`.
 */
class TahunAjaran extends BaseController
{
    use SettingsPage;

    private AcademicYearModel $years;

    public function __construct()
    {
        $this->years = model(AcademicYearModel::class);
    }

    public function index(): ResponseInterface
    {
        $db   = db_connect();
        $rows = [];

        foreach ($this->years->newestFirst() as $year) {
            $id     = (int) $year['id'];
            $rows[] = [
                'id'            => $id,
                'code'          => (string) $year['code'],
                'name'          => (string) $year['name'],
                'starts_on'     => (string) ($year['starts_on'] ?? ''),
                'ends_on'       => (string) ($year['ends_on'] ?? ''),
                'dates'         => self::dateRange($year['starts_on'] ?? null, $year['ends_on'] ?? null),
                'status'        => (string) $year['status'],
                'is_current'    => (int) $year['is_current'] === 1,
                'waves'         => $db->table('registration_waves')->where('academic_year_id', $id)->where('deleted_at', null)->countAllResults(),
                'registrations' => $db->table('registrations')->where('academic_year_id', $id)->where('deleted_at', null)->countAllResults(),
                'deletable'     => (int) $year['is_current'] !== 1 && ! $this->inUse($id),
                'update_url'    => url_to('tahun-ajaran.ubah', $id),
                'current_url'   => url_to('tahun-ajaran.aktif', $id),
                'delete_url'    => url_to('tahun-ajaran.hapus', $id),
            ];
        }

        return Inertia::render('Pendaftaran/Pengaturan/TahunAjaran', [
            'title'       => lang('Pendaftaran.years.title'),
            'description' => lang('Pendaftaran.years.intro'),
            'breadcrumbs' => $this->breadcrumbs(lang('Pendaftaran.years.title')),
            'years'       => $rows,
            'statuses'    => AcademicYearModel::STATUSES,
            'suggested'   => self::nextCode($rows === [] ? null : $rows[0]['code']),
            'create_url'  => url_to('tahun-ajaran'),
        ], lang: ['Pendaftaran', 'App']);
    }

    public function create(): RedirectResponse
    {
        return $this->save(null);
    }

    public function update(int $id): RedirectResponse
    {
        $year = $this->years->find($id);

        return $year === null ? $this->notFound() : $this->save($year);
    }

    public function makeCurrent(int $id): RedirectResponse
    {
        $year = $this->years->find($id);

        if ($year === null) {
            return $this->notFound();
        }

        $before = $this->years->current();
        $this->years->makeCurrent($id);
        service('audit')->log('academic_year_current', 'academic_years', $id, ['is_current' => $before['code'] ?? null], ['is_current' => $year['code']], 'Tahun berjalan diganti ke ' . $year['code']);

        return redirect()->route('tahun-ajaran')->with('message', lang('Pendaftaran.years.madeCurrent', [$year['code']]));
    }

    public function delete(int $id): RedirectResponse
    {
        $year = $this->years->find($id);

        if ($year === null) {
            return $this->notFound();
        }

        if ((int) $year['is_current'] === 1) {
            return redirect()->route('tahun-ajaran')->with('error', lang('Pendaftaran.years.deleteCurrent'));
        }

        if ($this->inUse($id)) {
            return redirect()->route('tahun-ajaran')->with('error', lang('Pendaftaran.years.inUse', [$year['code']]));
        }

        $this->years->delete($id);

        return redirect()->route('tahun-ajaran')->with('message', lang('Pendaftaran.years.deleted', [$year['code']]));
    }

    /**
     * @param array<string, mixed>|null $year
     */
    private function save(?array $year): RedirectResponse
    {
        $rules = [
            'code'      => ['label' => lang('Pendaftaran.years.code'), 'rules' => 'required|max_length[9]'],
            'name'      => ['label' => lang('Pendaftaran.years.name'), 'rules' => 'permit_empty|max_length[40]'],
            'starts_on' => ['label' => lang('Pendaftaran.years.startsOn'), 'rules' => 'permit_empty|valid_date[Y-m-d]'],
            'ends_on'   => ['label' => lang('Pendaftaran.years.endsOn'), 'rules' => 'permit_empty|valid_date[Y-m-d]'],
            'status'    => ['label' => lang('Pendaftaran.years.status'), 'rules' => 'required|in_list[' . implode(',', AcademicYearModel::STATUSES) . ']', 'errors' => ['in_list' => lang('Pendaftaran.years.statusInvalid'), 'required' => lang('Pendaftaran.years.statusInvalid')]],
        ];

        if (! $this->validate($rules)) {
            return $this->backWithErrors($this->validator->getErrors());
        }

        $code   = AcademicYearModel::validCode((string) $this->request->getPost('code'));
        $data   = [
            'code'      => $code,
            'name'      => $this->text('name') ?? lang('Pendaftaran.years.nameDefault', [(string) $code]),
            'starts_on' => $this->text('starts_on'),
            'ends_on'   => $this->text('ends_on'),
            'status'    => (string) $this->request->getPost('status'),
        ];
        $errors = [];

        if ($code === null) {
            $errors['code'] = lang('Pendaftaran.years.codeInvalid');
        } elseif (($other = $this->years->byCode($code)) !== null && (int) $other['id'] !== (int) ($year['id'] ?? 0)) {
            $errors['code'] = lang('Pendaftaran.years.codeTaken', [$code]);
        }

        if ($data['starts_on'] !== null && $data['ends_on'] !== null && $data['ends_on'] <= $data['starts_on']) {
            $errors['ends_on'] = lang('Pendaftaran.years.endsBeforeStarts');
        }

        if ($year !== null && (int) $year['is_current'] === 1 && $data['status'] !== 'active') {
            $errors['status'] = lang('Pendaftaran.years.currentCannotArchive');
        }

        if ($errors !== []) {
            return $this->backWithErrors($errors);
        }

        if ($year === null) {
            $this->years->insert($data + ['is_current' => 0]);
        } else {
            $this->years->update((int) $year['id'], $data);
        }

        return redirect()->route('tahun-ajaran')->with('message', lang('Pendaftaran.years.saved', [$code]));
    }

    /**
     * True when waves, registrations or test sessions (deleted ones too) belong to the year.
     */
    private function inUse(int $id): bool
    {
        $db = db_connect();

        foreach (['registration_waves', 'registrations', 'test_sessions'] as $table) {
            if ($db->tableExists($table) && $db->table($table)->where('academic_year_id', $id)->countAllResults() > 0) {
                return true;
            }
        }

        return false;
    }

    private function notFound(): RedirectResponse
    {
        return redirect()->route('tahun-ajaran')->with('error', lang('Pendaftaran.notFound'));
    }

    private static function dateRange(?string $starts, ?string $ends): string
    {
        if (($starts ?? '') === '' && ($ends ?? '') === '') {
            return '';
        }

        return trim(self::displayDate($starts) . ' – ' . self::displayDate($ends), ' –');
    }

    /**
     * The year after the newest one ("2028/2029"), or the coming one when there is none.
     */
    private static function nextCode(?string $newest): string
    {
        $first = $newest !== null ? (int) substr($newest, 0, 4) + 1 : (int) date('Y') + ((int) date('n') >= 7 ? 1 : 0);

        return $first . '/' . ($first + 1);
    }
}
