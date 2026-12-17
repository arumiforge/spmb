<?php

declare(strict_types=1);

namespace Modules\Pesan\Controllers;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Pendaftaran\Services\WhatsAppLinks;
use Modules\Pesan\Libraries\Drivers\Drivers;
use Modules\Pesan\Libraries\SecretBox;
use Modules\Pesan\Services\ProviderSettings;

/**
 * Pengaturan → Layanan WhatsApp (route filter permission:sistem.modul, Super Admin only, D-157). React page
 * `Pesan/LayananWhatsApp`: driver (none / uji coba / Fonnte), the Fonnte token (stored encrypted; only its last 4
 * characters reach the browser; an empty field keeps it; "Hapus token" forgets it), the device number, the send
 * pace, the webhook address with its secret ("Buat alamat baru" rotates it) and "Kirim pesan uji" through
 * Drivers::current().
 *
 * Input of update(): driver, token, device, batchSize, pauseSeconds, maxAttempts. kirimUji(): phone.
 */
class LayananWhatsApp extends BaseController
{
    public function index(): ResponseInterface
    {
        $status = ProviderSettings::status();
        $hint   = (string) setting('Pesan.fonnteTokenHint');
        $saved  = (string) setting('Pesan.fonnteToken') !== '';
        $test   = session()->getFlashdata('pesanUji');
        $device = (string) setting('Pesan.fonnteDevice');

        return Inertia::render('Pesan/LayananWhatsApp', [
            'title'       => lang('PesanPengaturan.provider.title'),
            'description' => lang('PesanPengaturan.provider.intro'),
            'breadcrumbs' => [
                ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
                ['label' => 'Pengaturan'],
                ['label' => lang('PesanPengaturan.provider.title')],
            ],
            'status'     => $status,
            'connected'  => Drivers::connected(),
            'device'     => $device,
            'tokenSaved' => $saved,
            'tokenHint'  => $saved ? $hint : '',
            'hasKey'     => SecretBox::available(),
            'values'     => [
                'driver'       => (string) setting('Pesan.driver'),
                'token'        => '',
                'device'       => $device === '' ? '' : '0' . substr($device, 2),
                'batchSize'    => (string) setting('Pesan.batchSize'),
                'pauseSeconds' => (string) setting('Pesan.pauseSeconds'),
                'maxAttempts'  => (string) setting('Pesan.maxAttempts'),
            ],
            'limits'     => array_map(static fn (array $range): array => ['min' => $range[0], 'max' => $range[1]], ProviderSettings::LIMITS),
            'webhookUrl' => ProviderSettings::webhookUrl(),
            'testResult' => is_array($test) ? ['ok' => (bool) ($test['ok'] ?? false), 'text' => (string) ($test['text'] ?? '')] : null,
            'links'      => [
                'action'      => url_to('pesan.layanan'),
                'removeToken' => url_to('pesan.layanan.hapus-token'),
                'rotate'      => url_to('pesan.layanan.alamat-baru'),
                'test'        => url_to('pesan.layanan.kirim-uji'),
            ],
        ], lang: ['PesanPengaturan', 'PesanStatus', 'App']);
    }

    public function update(): RedirectResponse
    {
        $input = [];

        foreach (['driver', 'token', 'device', 'batchSize', 'pauseSeconds', 'maxAttempts'] as $key) {
            $input[$key] = $this->request->getPost($key);
        }

        [$errors, $changed] = (new ProviderSettings())->save($input);

        // The typed token never goes back into the session (old input).
        service('superglobals')->unsetPost('token');

        if ($errors !== []) {
            return redirect()->route('pesan.layanan')->withInput()->with('errors', $errors);
        }

        return redirect()->route('pesan.layanan')->with('message', lang($changed ? 'PesanPengaturan.provider.saved' : 'PesanPengaturan.provider.unchanged'));
    }

    public function removeToken(): RedirectResponse
    {
        (new ProviderSettings())->removeToken();

        return redirect()->route('pesan.layanan')->with('message', lang('PesanPengaturan.provider.tokenRemoved'));
    }

    public function rotate(): RedirectResponse
    {
        (new ProviderSettings())->rotateWebhook();

        return redirect()->route('pesan.layanan')->with('message', lang('PesanPengaturan.provider.webhookRotated'));
    }

    /**
     * One test message to the number typed, through the connected driver; the result shows on the page.
     */
    public function test(): RedirectResponse
    {
        $phone = WhatsAppLinks::normalise((string) $this->request->getPost('phone'));

        if ($phone === null) {
            return redirect()->route('pesan.layanan')->withInput()->with('errors', ['phone' => lang('PesanPengaturan.provider.deviceInvalid')]);
        }

        $driver = Drivers::current();

        if ($driver === null) {
            return redirect()->route('pesan.layanan')->with('pesanUji', ['ok' => false, 'text' => lang('PesanPengaturan.provider.testNotConnected')]);
        }

        $result = $driver->send($phone, lang('PesanPengaturan.provider.testBody', [(string) setting('School.name')]));

        if ($result->ok) {
            $text = $result->messageId === null
                ? lang('PesanPengaturan.provider.testOkNoId', [$phone])
                : lang('PesanPengaturan.provider.testOk', [$phone, $result->messageId]);
        } else {
            $text = lang('PesanPengaturan.provider.testFailed', [(string) $result->error]);
        }

        return redirect()->route('pesan.layanan')->with('pesanUji', ['ok' => $result->ok, 'text' => $text]);
    }
}
