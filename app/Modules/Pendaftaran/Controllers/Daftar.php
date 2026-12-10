<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Controllers;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Factory;
use App\Libraries\Inertia\Inertia;
use App\Libraries\Inertia\PublicProps;
use App\Libraries\Locales;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use DateTimeImmutable;
use Modules\Berkas\Models\DocumentTypeModel;
use Modules\Berkas\Services\UploadDrafts;
use Modules\Berkas\Services\UploadInput;
use Modules\Berkas\Services\UploadRejected;
use Modules\Pendaftaran\Exceptions\NumberSequenceFull;
use Modules\Pendaftaran\Exceptions\RegistrationClosed;
use Modules\Pendaftaran\Exceptions\StatementsMissing;
use Modules\Pendaftaran\Libraries\FormFields;
use Modules\Pendaftaran\Libraries\RegistrationForm;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Pendaftaran\Models\ClassStatementModel;
use Modules\Pendaftaran\Models\ClassTypeModel;
use Modules\Pendaftaran\Models\RegistrationWaveModel;
use Modules\Pendaftaran\Services\RegistrationService;
use Modules\Pendaftaran\Services\WaveResolver;
use Modules\Referensi\Libraries\RegionInput;
use Throwable;

/**
 * Public registration /daftar (overhaul stage 5, FR-REG-01, D-107, D-115…D-121): React pages
 * `Pendaftaran/Daftar` and `Pendaftaran/DaftarSelesai`, rendered on the server. Props are described in
 * Pages/daftar/types.ts. Files of the documents step are upload drafts (D-118) held under a random token
 * in the visitor's session (never in the page) and attached when the registration is saved. The server
 * decides the wave from the time of saving; a refused form never issues a number. The success page
 * shows the number and the private link once (D-008, D-034); a reload goes to the status check.
 */
class Daftar extends BaseController
{
    /**
     * Form submissions and file uploads per IP address per minute (spam protection).
     */
    public const SUBMITS_PER_MINUTE = 5;

    public const UPLOADS_PER_MINUTE = 20;

    /**
     * Session keys: the upload-draft token of this visitor's form and the data of the success page.
     */
    public const DRAFT_KEY = 'daftar_draft_token';

    public const DONE_KEY = 'daftar_selesai';

    public function index(): ResponseInterface
    {
        $year   = model(AcademicYearModel::class, false)->current();
        $reason = (new RegistrationService())->publicClosedReason();
        $props  = [
            'closed'       => null,
            'academicYear' => (string) ($year['code'] ?? ''),
            'wave'         => null,
            'classes'      => [],
            'statements'   => [],
            'fields'       => (object) [],
            'documents'    => [],
            'uploads'      => [],
            'links'        => $this->links(),
        ];

        if ($reason !== null) {
            $next            = $reason === 'no_wave' && $year !== null ? (new WaveResolver())->next((int) $year['id']) : null;
            $props['closed'] = [
                'reason'   => $reason,
                'nextWave' => $next === null ? null : [
                    'name'         => localized($next, 'name'),
                    'opensAt'      => (string) $next['opens_at'],
                    'opensAtLabel' => self::dateTimeLabel((string) $next['opens_at']),
                ],
            ];
        } else {
            $wave      = (new WaveResolver())->resolve((int) $year['id']);
            $documents = $this->documents();

            $props['wave'] = [
                'name'          => localized($wave, 'name'),
                'closesAt'      => (string) $wave['closes_at'],
                'closesAtLabel' => self::dateTimeLabel((string) $wave['closes_at']),
            ];
            [$props['classes'], $props['statements']] = $this->classesAndStatements();
            $props['fields']                          = self::fields();
            $props['documents']                       = $documents;
            $props['uploads']                         = $documents === [] ? [] : $this->uploads(array_column($documents, 'id'));
        }

        return Inertia::render(
            'Pendaftaran/Daftar',
            PublicProps::with($props),
            lang: PublicProps::lang(['Daftar', 'Kit']),
            viewData: PublicProps::seo(lang('Daftar.title'), lang('Daftar.intro', [AcademicYearModel::currentCode()])),
            ssr: true,
        );
    }

    public function submit(): RedirectResponse
    {
        if (self::text($this->request->getPost('website')) !== '') {
            // Honeypot filled in: an automated submission. Nothing is saved and nothing is said.
            return redirect()->route('daftar');
        }

        if (! service('throttler')->check('daftar-' . md5((string) $this->request->getIPAddress()), self::SUBMITS_PER_MINUTE, MINUTE)) {
            return redirect()->route('daftar')->withInput()->with('error', lang('Daftar.errors.tooMany'));
        }

        $service = new RegistrationService();

        if ($service->publicClosedReason() !== null) {
            return redirect()->route('daftar')->with('error', lang('Daftar.errors.closed'));
        }

        [$data, $errors] = (new RegistrationForm())->check((array) $this->request->getPost());
        $berkas          = service('modules')->isEnabled('Berkas');
        $token           = $berkas ? $this->draftToken(false) : null;

        if ($berkas) {
            foreach ((new UploadDrafts())->missing((string) $token) as $type) {
                if (($type['kind'] ?? 'upload') === 'upload') {
                    $errors['documents.' . (int) $type['id']] = lang('Daftar.documents.missing', [localized($type, 'name')]);
                }
            }
        }

        if ($errors !== []) {
            return $this->backWithErrors($errors);
        }

        try {
            $result = $service->register(RegistrationForm::toRegistration($data), [
                'channel'     => 'public',
                'ip'          => (string) $this->request->getIPAddress(),
                'user_agent'  => (string) $this->request->getUserAgent(),
                'draft_token' => (string) $token,
            ]);
        } catch (NumberSequenceFull|RegistrationClosed) {
            return redirect()->route('daftar')->with('error', lang('Daftar.errors.closed'));
        } catch (StatementsMissing) {
            return $this->backWithErrors(['statements' => lang('Daftar.errors.statements')]);
        } catch (Throwable $e) {
            // Class and message only: no form values (NIK, NISN) in the log.
            log_message('error', 'Public registration failed: {class}: {message}', ['class' => $e::class, 'message' => $e->getMessage()]);

            return redirect()->route('daftar')->withInput()->with('error', lang('Daftar.errors.failed'));
        }

        $row     = $result['registration'];
        $session = session();
        $session->remove(self::DRAFT_KEY);

        $access = service('applicantAccess');

        if (method_exists($access, 'grant')) {
            $access->grant((int) $row['id']);
        }

        // A plain session key read once by done(), not flashdata: flashdata would also reach the page's
        // `flash` prop and would be lost if the asset-version reload (409) came in between.
        $session->set(self::DONE_KEY, [
            'number'      => (string) $row['registration_number'],
            'name'        => (string) $row['full_name'],
            'link'        => url_to('tautan', $result['token']),
            'method'      => (string) $row['method'],
            'classTypeId' => (int) $row['class_type_id'],
            'waveId'      => (int) $row['wave_id'],
        ]);

        return redirect()->route('daftar.selesai');
    }

    /**
     * POST /daftar/berkas: one file of the documents step (multipart `document_type_id` + `berkas`),
     * kept as an upload draft of this form. JSON answers for the page's own fetch.
     */
    public function upload(): ResponseInterface
    {
        if ((new RegistrationService())->publicClosedReason() !== null) {
            return $this->json(403, ['message' => lang('Daftar.errors.closed')]);
        }

        if (! service('throttler')->check('daftar-berkas-' . md5((string) $this->request->getIPAddress()), self::UPLOADS_PER_MINUTE, MINUTE)) {
            return $this->json(429, ['message' => lang('Daftar.errors.tooMany')]);
        }

        $type = $this->formType();

        if ($type === null) {
            return $this->json(422, ['message' => lang('Daftar.documents.failed')]);
        }

        try {
            $file  = UploadInput::read($this->request, UploadInput::FIELD);
            $draft = (new UploadDrafts())->store($this->draftToken(true), $type, $file['tmp'], $file['name']);
        } catch (UploadRejected $e) {
            return $this->json(422, ['message' => $e->getMessage()]);
        }

        return $this->json(200, ['upload' => [
            'documentTypeId' => (int) $type['id'],
            'name'           => (string) $draft['original_name'],
            'size'           => (int) $draft['size_bytes'],
        ]]);
    }

    /**
     * POST /daftar/berkas/hapus: removes this form's draft of one document type.
     */
    public function removeUpload(): ResponseInterface
    {
        $token  = $this->draftToken(false);
        $typeId = self::text($this->request->getPost('document_type_id'));

        if ($token !== null && ctype_digit($typeId) && service('modules')->isEnabled('Berkas')) {
            (new UploadDrafts())->discard($token, (int) $typeId);
        }

        return $this->json(200, ['ok' => true]);
    }

    /**
     * GET /daftar/selesai: the number, the private link and the next steps, shown once.
     */
    public function done(): ResponseInterface
    {
        $session = session();
        $done    = $session->get(self::DONE_KEY);

        if (! is_array($done)) {
            return redirect()->route('cek-status');
        }

        $session->remove(self::DONE_KEY);

        $class = model(ClassTypeModel::class, false)->withDeleted()->find((int) $done['classTypeId']);
        $wave  = model(RegistrationWaveModel::class, false)->withDeleted()->find((int) $done['waveId']);
        $paper = [];

        if (service('modules')->isEnabled('Berkas')) {
            foreach (model(DocumentTypeModel::class, false)->active() as $type) {
                $due = DocumentTypeModel::dueFor($type, (string) $done['method']);

                if (DocumentTypeModel::isPaper($type) && in_array($due, ['registration', 'reregistration'], true)) {
                    $paper[] = ['name' => localized($type, 'name'), 'due' => $due];
                }
            }
        }

        return Inertia::render('Pendaftaran/DaftarSelesai', PublicProps::with([
            'done' => [
                'number'    => (string) $done['number'],
                'name'      => (string) $done['name'],
                'className' => $class === null ? '' : localized($class, 'name'),
                'waveName'  => $wave === null ? '' : localized($wave, 'name'),
                'link'      => (string) $done['link'],
                'method'    => (string) $done['method'],
            ],
            'paperDocuments' => $paper,
            'testPending'    => (int) ($wave['test_schedule_pending'] ?? 0) === 1,
            'links'          => ['status' => url_to('cek-status'), 'home' => site_url('/')],
        ]), lang: PublicProps::lang(['Daftar', 'Kit']), viewData: ['title' => lang('Daftar.done.title') . ' · ' . setting('School.name')], ssr: true);
    }

    /**
     * "Senin, 5 Januari 2027 pukul 08.00 WIB" in the page's language.
     */
    public static function dateTimeLabel(string $value): string
    {
        helper(['locale', 'ui']);
        $date   = new DateTimeImmutable($value);
        $locale = Locales::current();

        return lang('Daftar.dateTime', [
            'day'  => locale_day_names($locale)[(int) $date->format('w')],
            'date' => tanggal_indo($date),
            'time' => $date->format($locale === 'id' ? 'H.i' : 'H:i'),
            'zone' => (string) setting('School.timezoneLabel'),
        ]);
    }

    /**
     * FormFields keys on the public form with their mode, in form order.
     *
     * @return array<string, string>|object
     */
    private static function fields(): array|object
    {
        $fields = new FormFields();
        $modes  = [];

        foreach ($fields->visible() as $field) {
            $modes[$field] = $fields->mode($field);
        }

        return $modes === [] ? (object) [] : $modes;
    }

    /**
     * Active classes and the active statements shown with them (every class first), in display order.
     *
     * @return array{0: list<array<string, mixed>>, 1: list<array<string, mixed>>}
     */
    private function classesAndStatements(): array
    {
        $classes = [];

        foreach (model(ClassTypeModel::class, false)->active() as $class) {
            $description = trim(localized($class, 'description'));
            $classes[]   = [
                'id'          => (int) $class['id'],
                'code'        => (int) $class['code'],
                'name'        => localized($class, 'name'),
                'description' => $description === '' ? null : $description,
            ];
        }

        $ids        = array_column($classes, 'id');
        $statements = [];
        $rows       = model(ClassStatementModel::class, false)->where('is_active', 1)
            ->orderBy('class_type_id IS NULL', 'DESC', false)->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')
            ->findAll();

        foreach ($rows as $statement) {
            $classId = $statement['class_type_id'] === null ? null : (int) $statement['class_type_id'];

            if ($classId !== null && ! in_array($classId, $ids, true)) {
                continue;
            }

            $statements[] = [
                'id'          => (int) $statement['id'],
                'classTypeId' => $classId,
                'code'        => (string) $statement['code'],
                'text'        => localized($statement, 'text'),
                'version'     => (int) $statement['version'],
                'required'    => (int) $statement['is_required'] === 1,
            ];
        }

        return [$classes, $statements];
    }

    /**
     * Document types asked inside the form (D-118): active, in_form, kind upload; none without Berkas.
     *
     * @return list<array<string, mixed>>
     */
    private function documents(): array
    {
        if (! service('modules')->isEnabled('Berkas')) {
            return [];
        }

        $out = [];

        foreach (model(DocumentTypeModel::class, false)->active() as $type) {
            if (! (bool) $type['in_form'] || DocumentTypeModel::isPaper($type)) {
                continue;
            }

            $description = trim(localized($type, 'description'));
            $out[]       = [
                'id'          => (int) $type['id'],
                'code'        => (string) $type['code'],
                'name'        => localized($type, 'name'),
                'description' => $description === '' ? null : $description,
                'required'    => (bool) $type['is_required'],
                'accept'      => [...DocumentTypeModel::mimesOf($type), ...array_map(static fn (string $ext): string => '.' . $ext, DocumentTypeModel::extensionsOf($type))],
                'formats'     => DocumentTypeModel::formatLabel($type),
                'maxBytes'    => (int) $type['max_size_kb'] * 1024,
                'template'    => DocumentTypeModel::templateShown($type)
                    ? ['url' => url_to('berkas.contoh', $type['code']), 'label' => DocumentTypeModel::templateLabel($type)]
                    : null,
            ];
        }

        return $out;
    }

    /**
     * Drafts this form already holds, for the document types on it.
     *
     * @param list<int> $typeIds
     *
     * @return list<array{documentTypeId: int, name: string, size: int}>
     */
    private function uploads(array $typeIds): array
    {
        $out = [];

        foreach ((new UploadDrafts())->forToken((string) $this->draftToken(true)) as $typeId => $draft) {
            if (in_array((int) $typeId, $typeIds, true)) {
                $out[] = ['documentTypeId' => (int) $typeId, 'name' => (string) $draft['original_name'], 'size' => (int) $draft['size_bytes']];
            }
        }

        return $out;
    }

    /**
     * An active in-form upload type from `document_type_id`, or null (also without Berkas).
     *
     * @return array<string, mixed>|null
     */
    private function formType(): ?array
    {
        $id = self::text($this->request->getPost('document_type_id'));

        if (! ctype_digit($id) || ! service('modules')->isEnabled('Berkas')) {
            return null;
        }

        $type = model(DocumentTypeModel::class, false)->find((int) $id);

        return $type !== null && (int) $type['is_active'] === 1 && (bool) $type['in_form'] && ! DocumentTypeModel::isPaper($type) ? $type : null;
    }

    /**
     * The upload-draft token of this visitor's form, created when $create.
     */
    private function draftToken(bool $create): ?string
    {
        $session = session();
        $token   = $session->get(self::DRAFT_KEY);

        if (is_string($token) && preg_match('/\A[a-f0-9]{64}\z/', $token) === 1) {
            return $token;
        }

        if (! $create) {
            return null;
        }

        $token = UploadDrafts::newToken();
        $session->set(self::DRAFT_KEY, $token);

        return $token;
    }

    /**
     * @return array<string, string|null>
     */
    private function links(): array
    {
        return [
            'submit'         => url_to('daftar'),
            'upload'         => url_to('daftar.berkas'),
            'removeUpload'   => url_to('daftar.berkas.hapus'),
            'schoolSearch'   => url_to('referensi.cari'),
            'regionChildren' => class_exists(RegionInput::class) && RegionInput::available() ? url_to('referensi.wilayah') : null,
            'requirements'   => site_url('persyaratan'),
            'schedule'       => site_url('jadwal'),
            'status'         => url_to('cek-status'),
            'home'           => site_url('/'),
        ];
    }

    /**
     * Back to the form with the errors in the `errors` prop (keyed by the posted names) and the input.
     *
     * @param array<string, string> $errors
     */
    private function backWithErrors(array $errors): RedirectResponse
    {
        return redirect()->route('daftar')->withInput()->with('errors', $errors);
    }

    /**
     * @param array<string, mixed> $body
     */
    private function json(int $status, array $body): ResponseInterface
    {
        $response = $this->response->setStatusCode($status)->setJSON($body);
        // The CSRF token regenerates after every POST; the next upload needs the fresh one.
        Factory::setXsrfCookie($response);

        return $response;
    }

    private static function text(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }
}
