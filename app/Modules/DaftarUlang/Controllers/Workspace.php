<?php

declare(strict_types=1);

namespace Modules\DaftarUlang\Controllers;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Shield\Entities\User;
use Modules\DaftarUlang\Libraries\WorkspaceTabs;
use Modules\DaftarUlang\Models\ReregistrationDocumentModel;
use Modules\DaftarUlang\Models\ReregistrationModel;
use Modules\DaftarUlang\Services\Lookup;
use Modules\DaftarUlang\Services\PaperOriginals;
use Modules\DaftarUlang\Services\ReregistrationService;
use Modules\Pendaftaran\Models\ClassTypeModel;
use Modules\Pendaftaran\Models\RegistrationModel;
use Modules\Pengumuman\Models\AdmissionResultModel;

/**
 * The re-registration workspace of one registration (D-127, D-160), permission daftar-ulang.proses, React page
 * `DaftarUlang/Workspace`: header (name, number, class, wave, year, accepted class, link to the registration
 * detail) with one status badge per area, then the tabs Ringkasan (blockers, actions, notes, exception and
 * confirmation), Berkas Asli (paper originals) and the extension tabs of Libraries\WorkspaceTabs (interview,
 * payment, equipment). A registration that may not re-register shows the reason and no actions.
 */
class Workspace extends BaseController
{
    public function show(int $id): ResponseInterface
    {
        $row = model(RegistrationModel::class, false)->withStudent($id)
            ?? throw PageNotFoundException::forPageNotFound(lang('DaftarUlang.notFound'));
        /** @var User $user */
        $user     = auth()->user();
        $reason   = Lookup::reason($row);
        $eligible = $reason === null;
        $rereg    = model(ReregistrationModel::class, false)->forRegistration($id);
        $status   = (string) ($rereg['status'] ?? $row['reregistration_status'] ?? ReregistrationModel::BELUM);
        $extra    = WorkspaceTabs::forWorkspace($row, $user);
        $number   = (string) $row['registration_number'];

        $response = Inertia::render('DaftarUlang/Workspace', [
            'title'       => (string) $row['full_name'],
            'description' => lang('DaftarUlang.workspace.intro', [$number]),
            'breadcrumbs' => [
                ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
                ['label' => lang('DaftarUlang.title'), 'url' => url_to('daftar-ulang')],
                ['label' => $number],
            ],
            'registration' => [
                'id'           => $id,
                'number'       => $number,
                'name'         => (string) $row['full_name'],
                'className'    => (string) $row['class_name'],
                'waveName'     => (string) $row['wave_name'],
                'academicYear' => (string) $row['academic_year'],
                'placedClass'  => self::placedClass($id),
            ],
            'eligible' => $eligible,
            'notice'   => $reason,
            'statuses' => [
                ['label' => lang('DaftarUlang.areas.reregistration'), 'group' => 'reregistration', 'status' => $status],
                ['label' => lang('DaftarUlang.areas.administration'), 'group' => 'administration', 'status' => (string) $row['administration_status']],
                ...$extra['statuses'],
            ],
            'reregistration' => self::reregistration($rereg, $status),
            'blockers'       => $eligible && ! in_array($status, ReregistrationModel::CLOSED, true) ? ReregistrationService::blockers($row) : [],
            'originals'      => $eligible ? (new PaperOriginals())->rows($id) : [],
            'tabs'           => $eligible ? $extra['tabs'] : [],
            'access'         => ['approve' => $user->can('daftar-ulang.setujui')],
            'limits'         => [
                'reasonMin' => ReregistrationService::REASON_MIN,
                'reasonMax' => ReregistrationService::REASON_MAX,
                'notesMax'  => ReregistrationService::NOTES_MAX,
                'noteMax'   => ReregistrationDocumentModel::NOTE_MAX,
            ],
            'links' => self::links($id, $row, $status, $eligible, $user),
        ], lang: ['DaftarUlang', 'Wawancara', 'Status', 'App']);

        // Personal data: never cached by the browser or a proxy.
        return $response->setHeader('Cache-Control', 'private, no-store');
    }

    /**
     * @param array<string, mixed>|null $rereg
     *
     * @return array<string, mixed>
     */
    private static function reregistration(?array $rereg, string $status): array
    {
        helper('ui');
        $names = PaperOriginals::names([$rereg['started_by'] ?? null, $rereg['confirmed_by'] ?? null]);
        $who   = static fn (mixed $at, mixed $by): ?array => $at === null ? null : [
            'at' => tanggal_indo((string) $at, true),
            'by' => $by === null ? null : ($names[(int) $by] ?? null),
        ];

        return [
            'status'          => $status,
            'exceptionReason' => $rereg['exception_reason'] ?? null,
            'started'         => $who($rereg['started_at'] ?? null, $rereg['started_by'] ?? null),
            'confirmed'       => $who($rereg['confirmed_at'] ?? null, $rereg['confirmed_by'] ?? null),
            'proofNumber'     => $rereg['proof_number'] ?? null,
            'notes'           => (string) ($rereg['notes'] ?? ''),
        ];
    }

    /**
     * Name of the class the child was accepted into, or null.
     */
    private static function placedClass(int $id): ?string
    {
        $result = model(AdmissionResultModel::class, false)->forRegistration($id);

        if ($result === null || $result['class_type_id'] === null) {
            return null;
        }

        $class = model(ClassTypeModel::class, false)->withDeleted()->find((int) $result['class_type_id']);

        return is_array($class) ? (string) $class['name'] : null;
    }

    /**
     * Action addresses the user may use now (null = not offered).
     *
     * @param array<string, mixed> $row
     *
     * @return array<string, string|null>
     */
    private static function links(int $id, array $row, string $status, bool $eligible, User $user): array
    {
        $approve = $user->can('daftar-ulang.setujui');
        $open    = in_array($status, [ReregistrationModel::BELUM, ReregistrationModel::DALAM_PROSES], true);
        $act     = static fn (bool $allowed, string $route): ?string => $eligible && $allowed ? url_to($route, $id) : null;
        $pending = ! in_array((string) $row['interview_status'], ['selesai', 'pengecualian_disetujui'], true);

        return [
            'lookup'             => url_to('daftar-ulang'),
            'detail'             => $user->can('pendaftar.view') ? url_to('pendaftar.detail', $id) : null,
            'start'              => $act($status === ReregistrationModel::BELUM, 'daftar-ulang.mulai'),
            'confirm'            => $act($status === ReregistrationModel::DALAM_PROSES, 'daftar-ulang.konfirmasi'),
            'withdraw'           => $act($open, 'daftar-ulang.mundur'),
            'cancel'             => $act($open, 'daftar-ulang.batal'),
            'reopen'             => $act($approve && ! $open, 'daftar-ulang.buka'),
            'notes'              => $act(true, 'daftar-ulang.catatan'),
            'interviewException' => $eligible && $approve && $open && $pending ? site_url('admin/daftar-ulang/' . $id . '/wawancara/pengecualian') : null,
            'proof'              => $eligible && $status === ReregistrationModel::SUDAH ? site_url('admin/daftar-ulang/' . $id . '/bukti') : null,
            'originals'          => $eligible && ! in_array($status, [ReregistrationModel::MUNDUR, ReregistrationModel::BATAL], true) ? site_url('admin/daftar-ulang/' . $id . '/berkas') : null,
        ];
    }
}
