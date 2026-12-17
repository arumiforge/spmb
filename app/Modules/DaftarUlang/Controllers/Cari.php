<?php

declare(strict_types=1);

namespace Modules\DaftarUlang\Controllers;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\DaftarUlang\Libraries\Eligibility;
use Modules\DaftarUlang\Services\Lookup;
use Modules\Pendaftaran\Models\AcademicYearModel;

/**
 * The re-registration desk (D-127, D-160), permission daftar-ulang.proses, React page `DaftarUlang/Cari`: one
 * field for the registration number and the card scanner (camera, typed text, USB scanner). POST cari resolves the
 * input with Services\Lookup and opens the workspace; when nothing matches or the child may not re-register, the
 * page comes back with the reason under the field (`errors.kode`). Also lists the re-registrations of the current
 * year that are in progress, newest first, to resume.
 */
class Cari extends BaseController
{
    /**
     * Rows of "Sedang diproses".
     */
    public const RESUME_LIMIT = 10;

    public function index(): ResponseInterface
    {
        $response = Inertia::render('DaftarUlang/Cari', [
            'title'       => lang('DaftarUlang.title'),
            'description' => lang('DaftarUlang.lookup.intro'),
            'breadcrumbs' => [
                ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
                ['label' => lang('DaftarUlang.title')],
            ],
            'inProgress' => self::inProgress(),
            'limits'     => ['input' => Lookup::INPUT_MAX],
            'links'      => ['find' => url_to('daftar-ulang.cari')],
        ], lang: ['DaftarUlang', 'Status', 'App']);

        // Children's names: never cached by the browser or a proxy.
        return $response->setHeader('Cache-Control', 'private, no-store');
    }

    public function find(): RedirectResponse
    {
        $input  = $this->request->getPost('kode');
        $result = (new Lookup())->find(is_scalar($input) ? (string) $input : '');

        if ($result['error'] !== null || $result['registration'] === null) {
            return redirect()->to(url_to('daftar-ulang'))->withInput()->with('errors', ['kode' => (string) $result['error']]);
        }

        return redirect()->to(url_to('daftar-ulang.workspace', (int) $result['registration']['id']));
    }

    /**
     * Eligible registrations of the current year whose re-registration is in progress, newest start first.
     *
     * @return list<array<string, mixed>>
     */
    private static function inProgress(): array
    {
        helper('ui');
        $yearId  = model(AcademicYearModel::class, false)->currentId();
        $builder = db_connect()->table('registrations r')
            ->select('r.id, r.registration_number, s.full_name, c.name AS class_name, w.name AS wave_name, rr.started_at')
            ->join('reregistrations rr', 'rr.registration_id = r.id')
            ->join('students s', 's.id = r.student_id')
            ->join('class_types c', 'c.id = r.class_type_id')
            ->join('registration_waves w', 'w.id = r.wave_id')
            ->where('r.academic_year_id', $yearId)
            ->where('rr.status', 'dalam_proses');

        $rows = Eligibility::apply($builder, 'r')
            ->orderBy('rr.started_at', 'DESC')
            ->orderBy('rr.id', 'DESC')
            ->limit(self::RESUME_LIMIT)
            ->get()->getResultArray();

        return array_map(static fn (array $row): array => [
            'id'        => (int) $row['id'],
            'number'    => (string) $row['registration_number'],
            'name'      => (string) $row['full_name'],
            'className' => (string) $row['class_name'],
            'waveName'  => (string) $row['wave_name'],
            'startedAt' => $row['started_at'] === null ? null : tanggal_indo((string) $row['started_at'], true),
            'url'       => url_to('daftar-ulang.workspace', (int) $row['id']),
        ], $rows);
    }
}
