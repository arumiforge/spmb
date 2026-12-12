<?php

declare(strict_types=1);

namespace Modules\Berkas\Controllers;

use App\Controllers\BaseController;
use App\Libraries\DataTable\TableParams;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use DateTimeImmutable;
use Modules\Berkas\Models\DocumentTypeModel;
use Modules\Berkas\Models\StudentDocumentModel;
use Modules\Berkas\Models\StudentDocumentVersionModel;
use Modules\Berkas\Services\AdminDocuments;
use Modules\Berkas\Services\DocumentService;
use Modules\Berkas\Services\DocumentStorage;
use Modules\Berkas\Services\PanelData;
use Modules\Berkas\Services\UploadInput;
use Modules\Berkas\Services\UploadRejected;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Pendaftaran\Models\ClassTypeModel;
use Modules\Pendaftaran\Models\RegistrationModel;
use Modules\Pendaftaran\Models\RegistrationWaveModel;
use Throwable;

/**
 * Staff work on documents (overhaul stage 8, D-118): the queue of uploads to check (React page
 * `Berkas/Periksa`), the file viewer, the committee's check of an upload, the receipt of a paper document
 * and an upload by staff on the applicant's behalf. Files stay outside public/ and are only sent through
 * file() (D-004). Every change goes through DocumentService, which audits it and recomputes the
 * registration's document status. Actions redirect back to the page they came from with a flash message.
 */
class Periksa extends BaseController
{
    /**
     * Status filter of the queue: without a choice it shows uploads waiting for a check.
     */
    public const QUEUE_STATUSES = ['semua', 'diterima', 'perlu_diperbaiki', 'ditolak'];

    /**
     * GET /admin/berkas: uploads of the current academic year, oldest first.
     */
    public function index(): ResponseInterface
    {
        $yearId  = model(AcademicYearModel::class, false)->currentId();
        $types   = array_values(array_filter(model(DocumentTypeModel::class, false)->ordered(), static fn (array $t): bool => ! DocumentTypeModel::isPaper($t)));
        $classes = model(ClassTypeModel::class, false)->orderBy('sort_order', 'ASC')->orderBy('code', 'ASC')->findAll();
        $waves   = model(RegistrationWaveModel::class, false)->forYear($yearId);

        $table = TableParams::make()
            ->sortable(['dikirim' => 'v.created_at', 'nama' => 's.full_name', 'nomor' => 'r.registration_number'], default: 'dikirim')
            ->searchable(['r.registration_number', 's.full_name'])
            ->filter('status', static function (BaseBuilder $query, string $status): void {
                if ($status !== 'semua') {
                    $query->where('d.status', $status);
                }
            }, self::QUEUE_STATUSES)
            ->filter('jenis', 'd.document_type_id', self::idMap($types))
            ->filter('kelas', 'r.class_type_id', self::idMap($classes))
            ->filter('gelombang', 'r.wave_id', self::idMap($waves))
            ->tiebreaker('d.id')
            ->fromRequest($this->request);

        return Inertia::render('Berkas/Periksa', [
            'title'       => lang('Berkas.queueTitle'),
            'description' => lang('Berkas.queueIntro'),
            'breadcrumbs' => [
                ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
                ['label' => lang('Berkas.queueTitle')],
            ],
            'documents' => static function () use ($table, $yearId): array {
                helper('ui');
                $builder = db_connect()->table('student_documents d')
                    ->select('d.id, d.status, d.note, d.registration_id, d.current_version_id, d.document_type_id, v.file_path, v.original_name, v.mime, v.size_bytes, v.uploaded_by, v.created_at AS uploaded_at, r.registration_number, r.status AS registration_status, s.full_name, t.name AS type_name, t.code AS type_code')
                    ->join('student_document_versions v', 'v.id = d.current_version_id')
                    ->join('registrations r', 'r.id = d.registration_id')
                    ->join('students s', 's.id = r.student_id')
                    ->join('document_types t', 't.id = d.document_type_id')
                    ->where('r.deleted_at', null)
                    ->where('r.academic_year_id', $yearId)
                    ->where('t.deleted_at', null);

                if (! isset($table->filters()['status'])) {
                    $builder->where('d.status', 'diunggah');
                }

                $result = $table->paginate($builder);
                $staff  = PanelData::staffNames(array_column($result['data'], 'uploaded_by'));

                $result['data'] = array_map(static fn (array $row): array => [
                    'id'           => (int) $row['id'],
                    'registration' => [
                        'id'     => (int) $row['registration_id'],
                        'number' => (string) $row['registration_number'],
                        'name'   => (string) $row['full_name'],
                        'url'    => url_to('pendaftar.detail', (int) $row['registration_id']),
                    ],
                    'type'        => ['id' => (int) $row['document_type_id'], 'name' => (string) $row['type_name']],
                    'status'      => (string) $row['status'],
                    'statusLabel' => lang('Status.document.' . $row['status']),
                    'note'        => trim((string) $row['note']) === '' ? null : (string) $row['note'],
                    'file'        => AdminDocuments::file($row, $staff),
                    'review'      => $row['registration_status'] === 'cancelled' ? null : url_to('berkas.periksa', (int) $row['id']),
                ], $result['data']);

                return $result;
            },
            'filters' => [
                'types'   => array_map(static fn (array $t): array => ['value' => (string) $t['id'], 'label' => (string) $t['name']], $types),
                'classes' => array_map(static fn (array $c): array => ['value' => (string) $c['id'], 'label' => (string) $c['name']], $classes),
                'waves'   => array_map(static fn (array $w): array => ['value' => (string) $w['id'], 'label' => (string) $w['name']], $waves),
            ],
        ], lang: ['Berkas', 'Status', 'App']);
    }

    /**
     * GET /admin/berkas/<doc>/lihat[?versi=<version>]: the stored file, inline.
     */
    public function file(int $id): ResponseInterface
    {
        $document = model(StudentDocumentModel::class, false)->findWithFile($id);

        if ($document === null) {
            throw PageNotFoundException::forPageNotFound(lang('Berkas.documentNotFound'));
        }

        $registration = model(RegistrationModel::class, false)->withStudent((int) $document['registration_id']);
        $file         = $document;
        $versionId    = (string) $this->request->getGet('versi');

        if ($versionId !== '') {
            $version = ctype_digit($versionId) ? model(StudentDocumentVersionModel::class, false)->find((int) $versionId) : null;
            $file    = $version !== null && (int) $version['student_document_id'] === $id ? $version : null;
        }

        $path = $registration === null || $file === null ? null : (new DocumentStorage())->path($file['file_path'] ?? null);

        if ($path === null) {
            throw PageNotFoundException::forPageNotFound(lang('Berkas.documentNotFound'));
        }

        $type = model(DocumentTypeModel::class, false)->withDeleted()->find((int) $document['document_type_id']);
        $mime = AdminDocuments::mime($file);
        $ext  = match ($mime) {
            'application/pdf' => 'pdf',
            'image/png'       => 'png',
            default           => 'jpg',
        };
        $name = preg_replace('/[^A-Za-z0-9_-]+/', '-', ($type['code'] ?? 'berkas') . '-' . $registration['registration_number']) . '.' . $ext;

        $this->response->removeHeader('Cache-Control');

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'inline; filename="' . $name . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setHeader('Content-Length', (string) filesize($path))
            ->setBody((string) file_get_contents($path));
    }

    /**
     * POST /admin/berkas/<doc>/periksa: status (diterima, perlu_diperbaiki, ditolak) and a note, required
     * unless the file is accepted (the applicant reads it).
     */
    public function verify(int $id): RedirectResponse
    {
        $document     = model(StudentDocumentModel::class, false)->findWithFile($id);
        $registration = $document === null ? null : model(RegistrationModel::class, false)->withStudent((int) $document['registration_id']);

        if ($document === null || $registration === null) {
            throw PageNotFoundException::forPageNotFound(lang('Berkas.documentNotFound'));
        }

        if ($registration['status'] === 'cancelled') {
            return redirect()->back()->with('error', lang('Berkas.errCancelledStaff'));
        }

        $status = (string) $this->request->getPost('status');
        $note   = trim((string) $this->request->getPost('note'));

        if (! in_array($status, DocumentService::VERDICTS, true)) {
            return redirect()->back()->withInput()->with('errors', ['status' => lang('Berkas.errVerdict')]);
        }

        if ($status !== 'diterima' && $note === '') {
            return redirect()->back()->withInput()->with('errors', ['note' => lang('Berkas.errNoteRequired')]);
        }

        if (mb_strlen($note) > 255) {
            return redirect()->back()->withInput()->with('errors', ['note' => lang('Berkas.errNoteTooLong', [255])]);
        }

        $type = model(DocumentTypeModel::class, false)->withDeleted()->find((int) $document['document_type_id']);

        try {
            (new DocumentService())->verify($document, $status, $note, (int) auth()->id());
        } catch (UploadRejected $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('message', lang('Berkas.verified.' . $status, [$type['name'] ?? '', $registration['full_name']]));
    }

    /**
     * POST /admin/pendaftar/<id>/berkas/<type>/terima: the school received a paper document (date, optional
     * note; the officer is the signed-in user). Nothing changes when it was received before.
     */
    public function receivePaper(int $registrationId, int $typeId): RedirectResponse
    {
        [$registration, $type] = $this->target($registrationId, $typeId);

        if (! DocumentTypeModel::isPaper($type)) {
            return redirect()->back()->with('error', lang('Berkas.errNotPaper'));
        }

        if ($registration['status'] === 'cancelled') {
            return redirect()->back()->with('error', lang('Berkas.errCancelledStaff'));
        }

        $documents = model(StudentDocumentModel::class, false);
        $current   = $documents->of($registrationId, $typeId);

        if (($current['received_at'] ?? null) !== null || ($current['status'] ?? null) === 'diterima') {
            return redirect()->back()->with('message', lang('Berkas.receivedAlready', [$type['name']]));
        }

        if (in_array($typeId, $documents->acceptedTypesOfStudent((int) $registration['student_id']), true)) {
            return redirect()->back()->with('message', lang('Berkas.receivedBefore', [$type['name']]));
        }

        $date = trim((string) $this->request->getPost('received_at'));
        $date = $date === '' ? date('Y-m-d') : $date;
        $day  = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        if ($day === false || $day->format('Y-m-d') !== $date || $date > date('Y-m-d')) {
            return redirect()->back()->withInput()->with('errors', ['received_at' => lang('Berkas.errReceivedDate')]);
        }

        $note = trim((string) $this->request->getPost('note'));

        if (mb_strlen($note) > 255) {
            return redirect()->back()->withInput()->with('errors', ['note' => lang('Berkas.errNoteTooLong', [255])]);
        }

        $receivedAt = $date === date('Y-m-d') ? date('Y-m-d H:i:s') : $date . ' 00:00:00';

        try {
            (new DocumentService())->receivePaper($registration, $type, (int) auth()->id(), $note, $receivedAt);
        } catch (UploadRejected $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('message', lang('Berkas.received', [$type['name'], $registration['full_name']]));
    }

    /**
     * POST /admin/pendaftar/<id>/berkas/<type>/unggah: a file (field `berkas`) uploaded by staff on the
     * applicant's behalf; it waits for a check like any upload.
     */
    public function upload(int $registrationId, int $typeId): RedirectResponse
    {
        [$registration, $type] = $this->target($registrationId, $typeId);

        if (DocumentTypeModel::isPaper($type)) {
            return redirect()->back()->with('error', lang('Berkas.errPaperNoUpload'));
        }

        if ($registration['status'] === 'cancelled') {
            return redirect()->back()->with('error', lang('Berkas.errCancelledStaff'));
        }

        try {
            $file = UploadInput::read($this->request, UploadInput::FIELD);
            (new DocumentService())->upload($registration, $type, $file['tmp'], $file['name'], (int) auth()->id());
        } catch (UploadRejected $e) {
            return redirect()->back()->with('errors', [UploadInput::FIELD => $e->getMessage()]);
        } catch (Throwable $e) {
            log_message('error', 'Staff upload failed: {class}: {message}', ['class' => $e::class, 'message' => $e->getMessage()]);

            return redirect()->back()->with('errors', [UploadInput::FIELD => lang('Berkas.errUploadFailed')]);
        }

        return redirect()->back()->with('message', lang('Berkas.uploadedStaff', [$type['name']]));
    }

    /**
     * The registration (not deleted) and the active document type an action is about.
     *
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    private function target(int $registrationId, int $typeId): array
    {
        $registration = model(RegistrationModel::class, false)->withStudent($registrationId);
        $type         = model(DocumentTypeModel::class, false)->find($typeId);

        if ($registration === null || $type === null || (int) $type['is_active'] !== 1) {
            throw PageNotFoundException::forPageNotFound(lang('Berkas.documentNotFound'));
        }

        return [$registration, $type];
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
