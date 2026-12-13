<?php

declare(strict_types=1);

namespace Modules\Asisten\Controllers;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\I18n\Time;
use Modules\Asisten\Libraries\AiGateway;
use Modules\Asisten\Libraries\ProviderKeys;
use Modules\Asisten\Libraries\UsageLimiter;
use Modules\Asisten\Models\ProviderModel;
use Modules\Situs\Libraries\AdminPage;
use RuntimeException;

/**
 * Pengaturan → Koneksi AI (asisten.ai, Super Admin only, D-110): the AI switch, limits, question
 * length and extra instruction, and the list of OpenAI-compatible connections (name, base URL over
 * https, model, API key, timeout, max tokens, temperature, on/off, order) with "Tes koneksi".
 *
 * React page `Asisten/Admin/Ai`. The API key is encrypted before it is stored and never sent back to the
 * browser: the page only learns whether a key is saved, an empty key field keeps the saved key, and the audit log records only that the key
 * changed ("[disembunyikan]").
 */
class KoneksiAi extends BaseController
{
    private const SETTINGS = [
        'dailyVisitorLimit' => [0, 1000],
        'dailySiteLimit'    => [0, 100000],
        'perMinuteLimit'    => [1, 60],
        'maxLength'         => [50, 1000],
    ];

    private ProviderModel $providers;

    public function __construct()
    {
        $this->providers = model(ProviderModel::class);
    }

    public function index(): ResponseInterface
    {
        return $this->page(null);
    }

    public function update(): RedirectResponse
    {
        $rules = [];

        foreach (self::SETTINGS as $key => [$min, $max]) {
            $rules[$key] = ['label' => lang('Asisten.field' . ucfirst($key)), 'rules' => "required|is_natural|greater_than_equal_to[{$min}]|less_than_equal_to[{$max}]", 'errors' => self::between($min, $max)];
        }

        $rules['extraInstructions'] = ['label' => lang('Asisten.fieldExtraInstructions'), 'rules' => 'permit_empty|max_length[2000]', 'errors' => ['max_length' => lang('Asisten.instructionsTooLong', ['2.000'])]];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $values = ['aiEnabled' => $this->request->getPost('aiEnabled') === '1'];

        foreach (array_keys(self::SETTINGS) as $key) {
            $values[$key] = (int) $this->request->getPost($key);
        }

        $values['extraInstructions'] = trim(str_replace("\r\n", "\n", (string) $this->request->getPost('extraInstructions')));
        $old                         = [];
        $new                         = [];

        foreach ($values as $key => $value) {
            $current = setting('Asisten.' . $key);

            if ($current !== $value) {
                $old[$key] = $current;
                $new[$key] = $value;
                setting('Asisten.' . $key, $value);
            }
        }

        if ($new !== []) {
            service('audit')->log('settings_updated', 'settings', 'Asisten', $old, $new, 'Pengaturan AI Tanya Asisten diubah');
        }

        return redirect()->route('asisten.ai')->with('message', lang('Asisten.saved'));
    }

    /**
     * The page with the "Tambah koneksi" dialog open.
     */
    public function new(): ResponseInterface
    {
        return $this->page('new');
    }

    public function create(): RedirectResponse
    {
        $data = $this->posted(true);

        if ($data === null) {
            return $this->backWithErrors();
        }

        $data['sort_order'] = $this->providers->nextSortOrder();
        $this->providers->insert($data);
        $id = (int) $this->providers->getInsertID();
        service('audit')->log('created', 'asisten_providers', $id, null, self::auditValues($data), 'Koneksi AI ditambah: ' . $data['name']);

        return redirect()->route('asisten.ai')->with('message', lang('Asisten.providerSaved', [$data['name']]));
    }

    /**
     * The page with the "Ubah koneksi" dialog of connection $id open.
     */
    public function edit(int $id): RedirectResponse|ResponseInterface
    {
        if ($this->providers->find($id) === null) {
            return redirect()->route('asisten.ai')->with('error', lang('Asisten.providerNotFound'));
        }

        return $this->page($id);
    }

    public function updateProvider(int $id): RedirectResponse
    {
        $provider = $this->providers->find($id);

        if ($provider === null) {
            return redirect()->route('asisten.ai')->with('error', lang('Asisten.providerNotFound'));
        }

        $data = $this->posted(false);

        if ($data === null) {
            return $this->backWithErrors();
        }

        // A changed address, model or key gets a fresh start in the rotation.
        if (isset($data['api_key']) || $data['base_url'] !== $provider['base_url'] || $data['model'] !== $provider['model']) {
            $data['rested_until'] = null;
            $data['last_error']   = null;
        }

        $this->providers->update($id, $data);
        $this->logChange($id, $provider, $data, 'Koneksi AI diubah: ' . $data['name']);

        return redirect()->route('asisten.ai')->with('message', lang('Asisten.providerSaved', [$data['name']]));
    }

    public function toggle(int $id): RedirectResponse
    {
        $provider = $this->providers->find($id);

        if ($provider === null) {
            return redirect()->route('asisten.ai')->with('error', lang('Asisten.providerNotFound'));
        }

        $active = $this->request->getPost('aktif') === '1';
        $data   = ['is_active' => (int) $active, 'rested_until' => null];
        $this->providers->update($id, $data);
        $this->logChange($id, $provider, $data, ($active ? 'Koneksi AI dinyalakan: ' : 'Koneksi AI dimatikan: ') . $provider['name']);

        return redirect()->to(url_to('asisten.ai') . '#koneksi-' . $id)->with('message', lang($active ? 'Asisten.providerOn' : 'Asisten.providerOff', [$provider['name']]));
    }

    /**
     * New order of the connections (the order they are tried in): `ids` are all connection ids, in one
     * transaction, logged once with the old and new order of names.
     */
    public function reorder(): RedirectResponse
    {
        $list  = $this->providers->ordered();
        $ids   = array_map('intval', array_column($list, 'id'));
        $order = AdminPage::order($this->request->getPost('ids'), $ids);

        if ($order === null || $ids === []) {
            return redirect()->route('asisten.ai')->with('error', lang('Asisten.orderInvalid'));
        }

        if ($order !== $ids) {
            $names = array_column($list, 'name', 'id');
            $db    = db_connect();
            $db->transException(true)->transStart();

            foreach ($order as $position => $id) {
                $this->providers->builder()->where('id', $id)->update(['sort_order' => ($position + 1) * 10]);
            }

            $db->transComplete();
            service('audit')->log(
                'settings_updated',
                'settings',
                'AsistenProviders',
                ['order' => array_values(array_map(static fn (int $id): string => (string) $names[$id], $ids))],
                ['order' => array_values(array_map(static fn (int $id): string => (string) $names[$id], $order))],
                'Urutan koneksi AI diubah',
            );
        }

        return redirect()->route('asisten.ai')->with('message', lang('Asisten.orderSaved'));
    }

    public function test(int $id): RedirectResponse
    {
        $provider = $this->providers->find($id);

        if ($provider === null) {
            return redirect()->route('asisten.ai')->with('error', lang('Asisten.providerNotFound'));
        }

        $result = (new AiGateway($this->providers))->test($provider);

        return redirect()->to(url_to('asisten.ai') . '#koneksi-' . $id)
            ->with($result['ok'] ? 'message' : 'error', lang($result['ok'] ? 'Asisten.testPassed' : 'Asisten.testFailed', [$provider['name'], $result['message']]));
    }

    public function delete(int $id): RedirectResponse
    {
        $provider = $this->providers->find($id);

        if ($provider === null) {
            return redirect()->route('asisten.ai')->with('error', lang('Asisten.providerNotFound'));
        }

        $this->providers->delete($id);
        service('audit')->log('deleted', 'asisten_providers', $id, self::auditValues($provider), null, 'Koneksi AI dihapus: ' . $provider['name']);

        return redirect()->route('asisten.ai')->with('message', lang('Asisten.providerDeleted', [$provider['name']]));
    }

    /**
     * Back to the form with the typed values, except the API key (never kept in the session).
     */
    private function backWithErrors(): RedirectResponse
    {
        service('superglobals')->unsetPost('api_key');

        return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
    }

    /**
     * The React page `Asisten/Admin/Ai`; $editing opens the add ('new') or edit (id) dialog. The API key and
     * its hint never go to the browser: only whether a key is saved.
     */
    private function page(int|string|null $editing): ResponseInterface
    {
        $now       = Time::now()->toDateTimeString();
        $providers = [];

        foreach ($this->providers->ordered() as $row) {
            $id      = (int) $row['id'];
            $active  = (int) $row['is_active'] === 1;
            $resting = $active && $row['rested_until'] !== null && (string) $row['rested_until'] > $now;

            $providers[] = [
                'id'        => $id,
                'name'      => (string) $row['name'],
                'baseUrl'   => (string) $row['base_url'],
                'model'     => (string) $row['model'],
                'active'    => $active,
                'state'     => ! $active ? 'off' : ($resting ? 'resting' : 'on'),
                'restingTo' => $resting ? tanggal_indo((string) $row['rested_until'], true) : null,
                'meta'      => lang('Asisten.providerMeta', [(int) $row['timeout_seconds'], (int) $row['max_tokens'], (string) $row['temperature']]),
                'lastUsed'  => $row['last_used_at'] === null ? null : tanggal_indo((string) $row['last_used_at'], true),
                'lastError' => $row['last_error'] === null ? null : lang('Asisten.lastError', [tanggal_indo((string) $row['last_error_at'], true), (string) $row['last_error']]),
                'keySaved'  => (string) ($row['api_key'] ?? '') !== '',
                'values'    => [
                    'name'            => (string) $row['name'],
                    'base_url'        => (string) $row['base_url'],
                    'model'           => (string) $row['model'],
                    'api_key'         => '',
                    'timeout_seconds' => (string) $row['timeout_seconds'],
                    'max_tokens'      => (string) $row['max_tokens'],
                    'temperature'     => (string) $row['temperature'],
                    'is_active'       => $active,
                ],
                'links' => [
                    'update' => url_to('asisten.koneksi.ubah', $id),
                    'toggle' => url_to('asisten.koneksi.aktifkan', $id),
                    'test'   => url_to('asisten.koneksi.tes', $id),
                    'delete' => url_to('asisten.koneksi.hapus', $id),
                ],
            ];
        }

        return Inertia::render('Asisten/Admin/Ai', [
            'title'       => lang('Asisten.aiTitle'),
            'description' => lang('Asisten.aiIntro'),
            'breadcrumbs' => [
                ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
                ['label' => 'Pengaturan'],
                ['label' => lang('Asisten.aiTitle')],
            ],
            'values' => [
                'aiEnabled'         => (bool) setting('Asisten.aiEnabled'),
                'dailyVisitorLimit' => (string) setting('Asisten.dailyVisitorLimit'),
                'dailySiteLimit'    => (string) setting('Asisten.dailySiteLimit'),
                'perMinuteLimit'    => (string) setting('Asisten.perMinuteLimit'),
                'maxLength'         => (string) setting('Asisten.maxLength'),
                'extraInstructions' => (string) setting('Asisten.extraInstructions'),
            ],
            'limits'    => array_map(static fn (array $range): array => ['min' => $range[0], 'max' => $range[1]], self::SETTINGS),
            'providers' => $providers,
            'editing'   => $editing,
            'usedToday' => (new UsageLimiter($this->request))->siteCountToday(),
            'widgetOn'  => (bool) setting('Asisten.enabled'),
            'hasKey'    => (string) config('Encryption')->key !== '',
            'how'       => array_values((array) lang('Asisten.aiHowItems')),
            'newValues' => ['name' => '', 'base_url' => 'https://', 'model' => '', 'api_key' => '', 'timeout_seconds' => '20', 'max_tokens' => '400', 'temperature' => '0.30', 'is_active' => true],
            'links'     => [
                'action' => url_to('asisten.ai'),
                'create' => url_to('asisten.koneksi.tambah'),
                'order'  => url_to('asisten.koneksi.urutkan'),
                'widget' => url_to('asisten.admin'),
            ],
        ], lang: ['Asisten', 'App']);
    }

    /**
     * Validated connection data from the form, or null (errors in $this->validator). The API key is
     * encrypted here; an empty key field on an existing connection keeps the saved key.
     *
     * @return array<string, mixed>|null
     */
    private function posted(bool $isNew): ?array
    {
        $post = [
            'name'            => trim((string) preg_replace('/\s+/u', ' ', (string) $this->request->getPost('name'))),
            'base_url'        => rtrim(trim((string) $this->request->getPost('base_url')), '/'),
            'model'           => trim((string) $this->request->getPost('model')),
            'timeout_seconds' => trim((string) $this->request->getPost('timeout_seconds')),
            'max_tokens'      => trim((string) $this->request->getPost('max_tokens')),
            'temperature'     => str_replace(',', '.', trim((string) $this->request->getPost('temperature'))),
        ];
        $key = trim((string) $this->request->getPost('api_key'));

        $rules = [
            'name'            => ['label' => lang('Asisten.fieldName'), 'rules' => 'required|max_length[80]', 'errors' => ['required' => lang('Asisten.nameRequired'), 'max_length' => lang('Asisten.nameTooLong', [80])]],
            'base_url'        => ['label' => lang('Asisten.fieldBaseUrl'), 'rules' => 'required|max_length[255]|valid_url_strict[https]', 'errors' => ['valid_url_strict' => lang('Asisten.baseUrlHttps')]],
            'model'           => ['label' => lang('Asisten.fieldModel'), 'rules' => 'required|max_length[120]|regex_match[/\A[^\s]+\z/]', 'errors' => ['required' => lang('Asisten.modelRequired'), 'max_length' => lang('Asisten.modelRequired'), 'regex_match' => lang('Asisten.modelNoSpaces')]],
            'timeout_seconds' => ['label' => lang('Asisten.fieldTimeout'), 'rules' => 'required|is_natural|greater_than_equal_to[3]|less_than_equal_to[120]', 'errors' => self::between(3, 120)],
            'max_tokens'      => ['label' => lang('Asisten.fieldMaxTokens'), 'rules' => 'required|is_natural|greater_than_equal_to[50]|less_than_equal_to[4000]', 'errors' => self::between(50, 4000)],
            'temperature'     => ['label' => lang('Asisten.fieldTemperature'), 'rules' => 'required|decimal|greater_than_equal_to[0]|less_than_equal_to[2]', 'errors' => array_fill_keys(['required', 'decimal', 'greater_than_equal_to', 'less_than_equal_to'], lang('Asisten.temperatureInvalid'))],
        ];

        $check = $post + ['api_key' => $key];

        if ($isNew) {
            $rules['api_key'] = ['label' => lang('Asisten.fieldApiKey'), 'rules' => 'required|max_length[500]', 'errors' => ['required' => lang('Asisten.apiKeyRequired')]];
        } else {
            $rules['api_key'] = ['label' => lang('Asisten.fieldApiKey'), 'rules' => 'permit_empty|max_length[500]'];
        }

        if (! $this->validateData($check, $rules)) {
            return null;
        }

        $data                    = $post + ['is_active' => (int) ($this->request->getPost('is_active') === '1')];
        $data['timeout_seconds'] = (int) $data['timeout_seconds'];
        $data['max_tokens']      = (int) $data['max_tokens'];
        $data['temperature']     = number_format((float) $data['temperature'], 2, '.', '');

        if ($key !== '') {
            try {
                $data['api_key'] = ProviderKeys::encrypt($key);
            } catch (RuntimeException) {
                $this->validator->setError('api_key', lang('Asisten.noEncryptionKey'));

                return null;
            }

            $data['key_hint'] = ProviderKeys::hint($key);
        }

        return $data;
    }

    /**
     * Logs the changed columns; a new key is recorded as "[disembunyikan]" only.
     *
     * @param array<string, mixed> $before
     * @param array<string, mixed> $data
     */
    private function logChange(int $id, array $before, array $data, string $description): void
    {
        [$old, $new] = service('audit')->diff(self::auditValues($before), self::auditValues($data));

        if (isset($data['api_key'])) {
            $old['api_key'] = '[disembunyikan]';
            $new['api_key'] = '[disembunyikan]';
        }

        unset($old['rested_until'], $new['rested_until'], $old['last_error'], $new['last_error']);

        if ($new !== []) {
            service('audit')->log('updated', 'asisten_providers', $id, $old, $new, $description);
        }
    }

    /**
     * The same "Isi angka … sampai …" message for every rule of a whole-number field.
     *
     * @return array<string, string>
     */
    private static function between(int $min, int $max): array
    {
        return array_fill_keys(['required', 'is_natural', 'greater_than_equal_to', 'less_than_equal_to'], lang('Asisten.numberBetween', [$min, $max]));
    }

    /**
     * Columns safe for the audit log: never the key, its hint or rotation details.
     *
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    private static function auditValues(array $row): array
    {
        return array_intersect_key($row, array_flip(['name', 'base_url', 'model', 'timeout_seconds', 'max_tokens', 'temperature', 'is_active']));
    }
}
