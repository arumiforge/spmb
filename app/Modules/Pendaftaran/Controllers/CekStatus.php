<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Controllers;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Factory;
use App\Libraries\Inertia\Inertia;
use App\Libraries\Inertia\PublicProps;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Berkas\Models\DocumentTypeModel;
use Modules\Berkas\Models\StudentDocumentModel;
use Modules\Berkas\Services\DocumentService;
use Modules\Berkas\Services\DocumentStorage;
use Modules\Berkas\Services\PanelData;
use Modules\Berkas\Services\UploadInput;
use Modules\Berkas\Services\UploadRejected;
use Modules\Kartu\Services\CardAvailability;
use Modules\Pendaftaran\Libraries\FormFields;
use Modules\Pendaftaran\Libraries\RegistrationForm;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Pendaftaran\Models\ClassTypeModel;
use Modules\Pendaftaran\Models\RegistrationModel;
use Modules\Pendaftaran\Models\RegistrationWaveModel;
use Modules\Pendaftaran\Services\RegistrationNumber;
use Modules\Pendaftaran\Services\RegistrationService;
use Modules\Pengumuman\Libraries\PublishedResult;
use Modules\Tes\Libraries\PublishedScores;
use Modules\Tes\Libraries\TestSchedule;
use Throwable;

/**
 * Applicant access without an account (overhaul stage 6, FR-REG-07, D-008, D-034): /cek-status (registration
 * number + date of birth, throttled per IP, one generic error that never says which of the two was wrong) and
 * the private link /tautan/<token> grant access to one registration for this browser session
 * (App\Libraries\ApplicantAccess). The status page shows the areas, the admission result once it is announced
 * (stage 13), the documents (re-upload when the committee asks), the test schedule and the card; /cek-status/ubah lets parents correct address and contact (audited by
 * the models). React pages `Pendaftaran/CekStatus`, `Pendaftaran/CekStatusData`, `Pendaftaran/CekStatusUbah`;
 * props are described in Pages/cek-status/types.ts.
 */
class CekStatus extends BaseController
{
    /**
     * Re-uploads per IP address per minute.
     */
    public const UPLOADS_PER_MINUTE = 20;

    /**
     * Status areas in display order; payment and equipment are filled in by later stages (16, 17).
     */
    public const AREAS = ['registration', 'documents', 'test', 'result', 'payment', 'equipment'];

    public static function throttleKey(string $ip): string
    {
        return 'cek-status-' . md5($ip);
    }

    public function index(): ResponseInterface
    {
        if ($this->current() !== null) {
            return redirect()->route('cek-status.data');
        }

        return Inertia::render('Pendaftaran/CekStatus', PublicProps::with([
            'example' => self::example(),
            'old'     => ['number' => (string) old('number', ''), 'birth_date' => (string) old('birth_date', '')],
            'links'   => [
                'action'   => url_to('cek-status'),
                'register' => service('modules')->isEnabled('Pendaftaran') ? url_to('daftar') : null,
                'home'     => site_url('/'),
            ],
        ]), lang: PublicProps::lang(['CekStatus']), viewData: PublicProps::seo(lang('CekStatus.title'), lang('CekStatus.intro')), ssr: true);
    }

    public function check(): RedirectResponse
    {
        $attempts = max(1, (int) setting('Pendaftaran.statusCheckAttempts'));

        if (! service('throttler')->check(self::throttleKey((string) $this->request->getIPAddress()), $attempts, MINUTE)) {
            return redirect()->route('cek-status')->withInput()->with('check_error', lang('CekStatus.throttled'));
        }

        $number = self::text($this->request->getPost('number'));
        $birth  = self::text($this->request->getPost('birth_date'));
        $row    = mb_strlen($number) > 30 ? null : model(RegistrationModel::class, false)->findByNumberAndBirthDate($number, $birth);

        if ($row === null) {
            // One message for a wrong number, a wrong date or both (no hint which one).
            return redirect()->route('cek-status')->withInput()->with('check_error', lang('CekStatus.failed'));
        }

        service('applicantAccess')->grant((int) $row['id']);
        service('audit')->log('status_checked', 'registrations', (int) $row['id'], null, null, 'Cek status dengan nomor dan tanggal lahir');

        return redirect()->route('cek-status.data');
    }

    /**
     * GET /tautan/<token>: the private link from the success page (only its SHA-256 is stored).
     */
    public function link(string $token): RedirectResponse
    {
        // Its own bucket: the token is long and random, so more opens per minute are safe, and a family that looked
        // up a number a few times on the same network can still use the link (a shared key kept the smaller count).
        if (! service('throttler')->check('cek-status-tautan-' . md5((string) $this->request->getIPAddress()), max(1, (int) setting('Pendaftaran.statusCheckAttempts')) * 2, MINUTE)) {
            return redirect()->route('cek-status')->with('check_error', lang('CekStatus.throttled'));
        }

        $row = model(RegistrationModel::class, false)->findByAccessToken($token);

        if ($row === null) {
            return redirect()->route('cek-status')->with('check_error', lang('CekStatus.linkInvalid'));
        }

        service('applicantAccess')->grant((int) $row['id']);
        service('audit')->log('status_checked', 'registrations', (int) $row['id'], null, null, 'Dibuka lewat tautan pribadi');

        return redirect()->route('cek-status.data');
    }

    public function show(): ResponseInterface
    {
        $row = $this->current();

        if ($row === null) {
            return $this->ended();
        }

        $class  = model(ClassTypeModel::class, false)->withDeleted()->find((int) $row['class_type_id']);
        $wave   = model(RegistrationWaveModel::class, false)->withDeleted()->find((int) $row['wave_id']);
        $form   = new RegistrationForm();
        $result = $this->result($row);

        $response = Inertia::render('Pendaftaran/CekStatusData', PublicProps::with([
            'registration' => [
                'number'            => (string) $row['registration_number'],
                'name'              => (string) $row['full_name'],
                'className'         => $class === null ? '' : localized($class, 'name'),
                'waveName'          => $wave === null ? '' : localized($wave, 'name'),
                'academicYear'      => (string) ($row['academic_year'] ?? ''),
                'registeredAt'      => (string) $row['registered_at'],
                'registeredAtLabel' => Daftar::dateTimeLabel((string) $row['registered_at']),
                'method'            => lang('Status.method.' . $row['method']),
                'cancelled'         => $row['status'] === 'cancelled',
            ],
            'areas'     => $this->areas($row, $result),
            'result'    => $result,
            'documents' => $this->documents($row),
            'test'      => $this->test($row, $wave),
            'card'      => $this->card($row),
            'contact'   => array_map(static fn (string $field): array => [
                'field' => $field,
                'label' => lang('Daftar.fields.' . $field),
                'value' => self::display($field, $row[$field] ?? null),
            ], $form->selfEditable()),
            'links' => [
                'edit'    => $row['status'] === 'cancelled' || $form->selfEditable() === [] ? null : url_to('cek-status.ubah'),
                'upload'  => url_to('cek-status.berkas'),
                'signOut' => url_to('cek-status.keluar'),
                'home'    => site_url('/'),
                'check'   => url_to('cek-status'),
            ],
        ]), lang: PublicProps::lang(['CekStatus', 'Status']), viewData: ['title' => lang('CekStatus.dataTitle') . ' · ' . setting('School.name')]);

        return self::private($response);
    }

    public function edit(): ResponseInterface
    {
        $row = $this->current();

        if ($row === null) {
            return $this->ended();
        }

        if ($row['status'] === 'cancelled') {
            return redirect()->route('cek-status.data')->with('error', lang('CekStatus.editClosed'));
        }

        $form   = new RegistrationForm();
        $fields = $form->selfEditable();
        $values = [];

        foreach ($fields as $field) {
            $values[$field] = (string) old($field, (string) ($row[$field] ?? ''));
        }

        $modes = [];

        foreach ($fields as $field) {
            $modes[$field] = (new FormFields())->mode($field);
        }

        $response = Inertia::render('Pendaftaran/CekStatusUbah', PublicProps::with([
            'name'   => (string) $row['full_name'],
            'number' => (string) $row['registration_number'],
            'fields' => $modes === [] ? (object) [] : $modes,
            'values' => $values === [] ? (object) [] : $values,
            'links'  => ['action' => url_to('cek-status.ubah'), 'back' => url_to('cek-status.data'), 'home' => site_url('/')],
        ]), lang: PublicProps::lang(['CekStatus', 'Daftar']), viewData: ['title' => lang('CekStatus.editTitle') . ' · ' . setting('School.name')]);

        return self::private($response);
    }

    public function update(): RedirectResponse
    {
        $row = $this->current();

        if ($row === null) {
            return $this->ended();
        }

        if ($row['status'] === 'cancelled') {
            return redirect()->route('cek-status.data')->with('error', lang('CekStatus.editClosed'));
        }

        $form            = new RegistrationForm();
        [$data, $errors] = $form->checkFields((array) $this->request->getPost(), $form->selfEditable());

        if ($errors !== []) {
            return redirect()->route('cek-status.ubah')->withInput()->with('errors', $errors)->with('error', lang('CekStatus.fixErrors'));
        }

        if (isset($data['contact_phone_owner']) && ! in_array($data['contact_phone_owner'], RegistrationService::OWNERS, true)) {
            unset($data['contact_phone_owner']);
        }

        // A region name typed here no longer matches the code picked on the form (D-111): clear the code.
        foreach (['village', 'district', 'regency', 'province'] as $region) {
            if (array_key_exists($region, $data) && (string) $data[$region] !== (string) ($row[$region] ?? '')) {
                $data[$region . '_code'] = null;
            }
        }

        $before  = $row;
        $updated = (new RegistrationService())->update((int) $row['id'], $data);
        $changed = array_filter(array_keys($data), static fn (string $f): bool => (string) ($before[$f] ?? '') !== (string) ($updated[$f] ?? ''));

        return redirect()->route('cek-status.data')->with('message', lang($changed === [] ? 'CekStatus.nothing' : 'CekStatus.saved'));
    }

    /**
     * POST /cek-status/berkas: a new file for a document the committee asked to replace (or one not yet
     * uploaded). Multipart `document_type_id` + `berkas`; JSON answer for the page's fetch.
     */
    public function upload(): ResponseInterface
    {
        $row = $this->current();

        if ($row === null) {
            return $this->json(401, ['message' => lang('CekStatus.ended')]);
        }

        if (! service('modules')->isEnabled('Berkas')) {
            return $this->json(404, ['message' => lang('CekStatus.uploadFailed')]);
        }

        if (! service('throttler')->check('cek-status-berkas-' . md5((string) $this->request->getIPAddress()), self::UPLOADS_PER_MINUTE, MINUTE)) {
            return $this->json(429, ['message' => lang('CekStatus.throttled')]);
        }

        $typeId = self::text($this->request->getPost('document_type_id'));
        $type   = ctype_digit($typeId) ? model(DocumentTypeModel::class, false)->find((int) $typeId) : null;

        if ($type === null || (int) $type['is_active'] !== 1 || DocumentTypeModel::isPaper($type)
                           || ! self::mayUpload(model(StudentDocumentModel::class, false)->of((int) $row['id'], (int) $type['id']))) {
            return $this->json(422, ['message' => lang('CekStatus.uploadFailed')]);
        }

        try {
            $file = UploadInput::read($this->request, UploadInput::FIELD);
            (new DocumentService())->upload($row, $type, $file['tmp'], $file['name'], null);
        } catch (UploadRejected $e) {
            return $this->json(422, ['message' => $e->getMessage()]);
        } catch (Throwable $e) {
            log_message('error', 'Applicant re-upload failed: {class}: {message}', ['class' => $e::class, 'message' => $e->getMessage()]);

            return $this->json(500, ['message' => lang('CekStatus.uploadFailed')]);
        }

        return $this->json(200, ['message' => lang('CekStatus.uploaded')]);
    }

    public function signOut(): RedirectResponse
    {
        service('applicantAccess')->revoke();

        return redirect()->route('cek-status')->with('message', lang('CekStatus.signedOut'));
    }

    /**
     * An example number in the current format, for the field's help text.
     */
    public static function example(): string
    {
        $year = model(AcademicYearModel::class, false)->current();

        // A fixed "random" part keeps the example the same on every visit.
        return RegistrationNumber::format(RegistrationNumber::currentFormat(), (string) ($year['code'] ?? date('Y')), 12, 1, 1, static fn (int $n): string => str_repeat('A', $n));
    }

    /**
     * Whether the applicant may (re)upload a file for a document: not uploaded yet, or the committee asked
     * for a new one ("Perlu diganti").
     *
     * @param array<string, mixed>|null $doc
     */
    public static function mayUpload(?array $doc): bool
    {
        return $doc === null || in_array($doc['status'], ['belum', 'ditolak', 'perlu_diperbaiki'], true);
    }

    /**
     * The registration this visitor may see, or null (no grant, expired or the registration was deleted).
     *
     * @return array<string, mixed>|null
     */
    private function current(): ?array
    {
        $access = service('applicantAccess');
        $id     = $access->id();

        if ($id === null) {
            return null;
        }

        $row = model(RegistrationModel::class, false)->withStudent($id);

        if ($row === null) {
            $access->revoke();
        }

        return $row;
    }

    private function ended(): RedirectResponse
    {
        return redirect()->route('cek-status')->with('warning', lang('CekStatus.ended'));
    }

    /**
     * The result area (Pengumuman on) is `published` only while a result is visible (PublishedResult), else
     * `none`: registrations.result_status alone never says "announced" (D-156).
     *
     * @param array<string, mixed>      $row
     * @param array<string, mixed>|null $result PublishedResult::forRegistration()
     *
     * @return list<array{key: string, status: string|null, label: string, help: string}>
     */
    private function areas(array $row, ?array $result): array
    {
        $values = [
            'registration' => ['applicant', (string) $row['status']],
            'documents'    => service('modules')->isEnabled('Berkas') ? ['documents', (string) $row['document_status']] : null,
            'test'         => service('modules')->isEnabled('Tes') ? ['test', (string) $row['test_status']] : null,
            'result'       => service('modules')->isEnabled('Pengumuman') ? ['result', $result === null ? 'none' : 'published'] : null,
            // Filled in by later stages: payments (16), equipment (17).
            'payment'   => ['later', null],
            'equipment' => ['later', null],
        ];
        $out = [];

        foreach (self::AREAS as $area) {
            if ($values[$area] === null) {
                continue;
            }

            [$group, $status] = $values[$area];
            $help             = $area === 'result' ? 'CekStatus.resultHelp.' . $status : 'CekStatus.areaHelp.' . ($status ?? 'later');
            $label            = match (true) {
                $status === null   => lang('CekStatus.later'),
                $area === 'result' => lang('CekStatus.resultStatus.' . $status),
                default            => lang('Status.' . $group . '.' . $status),
            };
            $out[] = [
                'key'    => $area,
                'group'  => $group,
                'status' => $status,
                'label'  => $label,
                'help'   => lang($help) === $help ? '' : lang($help),
            ];
        }

        return $out;
    }

    /**
     * The documents due now or later for this registration: uploads with re-upload when asked, paper
     * documents with their due moment. Hidden without Berkas.
     *
     * @param array<string, mixed> $row
     *
     * @return list<array<string, mixed>>
     */
    private function documents(array $row): array
    {
        if (! service('modules')->isEnabled('Berkas')) {
            return [];
        }

        helper('ui');
        $out = [];

        foreach (PanelData::rows($row) as $item) {
            $type = $item['type'];
            $doc  = $item['doc'];
            $due  = $item['due'];

            if ($due === 'none' && $doc === null) {
                continue;
            }

            $paper       = DocumentTypeModel::isPaper($type);
            $status      = $item['accepted_before'] ? 'diterima' : (string) ($doc['status'] ?? 'belum');
            $description = trim(localized($type, 'description'));
            $out[]       = [
                'id'          => (int) $type['id'],
                'name'        => localized($type, 'name'),
                'description' => $description === '' ? null : $description,
                'kind'        => $paper ? 'paper' : 'upload',
                'due'         => $due,
                'status'      => $status,
                'statusLabel' => lang('Status.document.' . $status),
                'note'        => in_array($status, ['ditolak', 'perlu_diperbaiki'], true) && trim((string) ($doc['note'] ?? '')) !== '' ? (string) $doc['note'] : null,
                'fileName'    => $paper ? null : (($doc['original_name'] ?? null) === null ? null : (string) $doc['original_name']),
                'receivedAt'  => $paper && ! empty($doc['received_at']) ? tanggal_indo(substr((string) $doc['received_at'], 0, 10)) : null,
                'canUpload'   => ! $paper && $row['status'] !== 'cancelled' && ! $item['accepted_before'] && self::mayUpload($doc),
                'accept'      => $paper ? [] : [...DocumentTypeModel::mimesOf($type), ...array_map(static fn (string $ext): string => '.' . $ext, DocumentTypeModel::extensionsOf($type))],
                'formats'     => $paper ? '' : DocumentTypeModel::formatLabel($type),
                'maxBytes'    => (int) $type['max_size_kb'] * 1024,
                'maxLabel'    => DocumentStorage::sizeLabel((int) $type['max_size_kb']),
                'template'    => ! $paper && DocumentTypeModel::templateShown($type)
                    ? ['url' => url_to('berkas.contoh', $type['code']), 'label' => DocumentTypeModel::templateLabel($type)]
                    : null,
            ];
        }

        return $out;
    }

    /**
     * The test schedule when one is assigned and shown to applicants; otherwise "akan diinformasikan" when the
     * wave's schedule is still pending (D-121), or "belum ada". `scores` holds the announced test scores
     * (PublishedScores, null until all are announced). Null without the Tes module.
     *
     * @param array<string, mixed>      $row
     * @param array<string, mixed>|null $wave
     *
     * @return array<string, mixed>|null
     */
    private function test(array $row, ?array $wave): ?array
    {
        if (! service('modules')->isEnabled('Tes')) {
            return null;
        }

        $tests    = new TestSchedule();
        $schedule = $tests->isVisibleToApplicants() ? $tests->forRegistration((int) $row['id']) : null;

        return [
            'schedule' => $schedule === null ? null : [
                'day'      => (string) $schedule['day'],
                'time'     => (string) $schedule['time'],
                'room'     => (string) $schedule['room'],
                'location' => $schedule['location'] === '' ? null : (string) $schedule['location'],
                'session'  => $schedule['session_label'] === '' ? null : (string) $schedule['session_label'],
            ],
            'pending' => $schedule === null && (int) ($wave['test_schedule_pending'] ?? 0) === 1,
            // Only after every score is announced (D-123, D-124); never notes or the committee's recommendation.
            'scores' => $row['status'] === 'cancelled' ? null : PublishedScores::forRegistration((int) $row['id']),
        ];
    }

    /**
     * The admission result the applicant may see (D-124, D-156): only through PublishedResult, i.e. approved or
     * published and attached to a visible result announcement; drafts and scheduled results give null and never
     * reach the props. Null without the Pengumuman module.
     *
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>|null
     */
    private function result(array $row): ?array
    {
        if (! service('modules')->isEnabled('Pengumuman')) {
            return null;
        }

        return PublishedResult::forRegistration($row);
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array{state: string, url: string|null}|null
     */
    private function card(array $row): ?array
    {
        if (! service('modules')->isEnabled('Kartu')) {
            return null;
        }

        if ($row['status'] === 'cancelled') {
            return ['state' => 'cancelled', 'url' => null];
        }

        return CardAvailability::allows($row)
            ? ['state' => 'available', 'url' => url_to('kartu.unduh')]
            : ['state' => 'waits', 'url' => null];
    }

    private static function display(string $field, mixed $value): string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return '';
        }

        if ($field === 'contact_phone_owner') {
            $key = 'Daftar.ownerOptions.' . $value;

            return lang($key) === $key ? $value : lang($key);
        }

        return $value;
    }

    /**
     * Personal data: never cached by the browser or a proxy.
     */
    private static function private(ResponseInterface $response): ResponseInterface
    {
        return $response->setHeader('Cache-Control', 'private, no-store');
    }

    /**
     * @param array<string, mixed> $body
     */
    private function json(int $status, array $body): ResponseInterface
    {
        $response = $this->response->setStatusCode($status)->setJSON($body);
        // The CSRF token regenerates after every POST; the next upload needs the fresh one (D-146).
        Factory::setXsrfCookie($response);

        return $response;
    }

    private static function text(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }
}
