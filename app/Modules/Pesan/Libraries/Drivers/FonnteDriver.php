<?php

declare(strict_types=1);

namespace Modules\Pesan\Libraries\Drivers;

use CodeIgniter\HTTP\CURLRequest;
use Config\Services;
use JsonException;
use Modules\Pesan\Libraries\SecretBox;
use SensitiveParameter;
use Throwable;

/**
 * Sends through Fonnte (D-157): `POST https://api.fonnte.com/send` with the device token in the `Authorization`
 * header (no "Bearer") and the form fields target, message and countryCode ("62", a string).
 *
 * Success: {"status": true, "id": ["80367170"], …} → SendResult::sent("80367170"). Refusals come back as
 * {"status": false, "reason": "…"} (some answers spell it "Status"): a wrong token or device, invalid input or
 * target and an empty quota are final; HTTP 429 and 5xx, network errors, timeouts and unreadable answers are
 * retryable. Error texts are Indonesian, for staff, and never contain the token.
 *
 * Tests pass a mocked client to the constructor; no test or session calls the real API.
 */
final class FonnteDriver implements WhatsAppDriver
{
    public const URL = 'https://api.fonnte.com/send';

    public const TIMEOUT = 15;

    /**
     * Fonnte reason (lower case, substring) => [language key, retryable].
     *
     * @var array<string, array{0: string, 1: bool}>
     */
    private const REASONS = [
        'token invalid'                   => ['tokenInvalid', false],
        'invalid token'                   => ['tokenInvalid', false],
        'unknown user'                    => ['tokenInvalid', false],
        'devices must belong'             => ['device', false],
        'device must belong'              => ['device', false],
        'input invalid'                   => ['input', false],
        'target invalid'                  => ['target', false],
        'invalid target'                  => ['target', false],
        'insufficient quota'              => ['quota', false],
        'disconnected device'             => ['disconnected', true],
        'device disconnected'             => ['disconnected', true],
        'request rate limit'              => ['busy', true],
        'rate limit'                      => ['busy', true],
    ];

    private readonly CURLRequest $client;

    public function __construct(
        #[SensitiveParameter]
        private readonly string $token,
        ?CURLRequest $client = null,
    ) {
        $this->client = $client ?? Services::curlrequest([], null, null, false);
    }

    /**
     * The driver for the saved token (Pengaturan → Layanan WhatsApp), or null when no token is saved or it
     * cannot be decrypted.
     */
    public static function fromSettings(?CURLRequest $client = null): ?self
    {
        $token = SecretBox::open((string) setting('Pesan.fonnteToken'));

        if ($token === null || trim($token) === '') {
            return null;
        }

        return new self(trim($token), $client);
    }

    public function name(): string
    {
        return 'fonnte';
    }

    public function send(string $phone, string $body): SendResult
    {
        try {
            $response = $this->client->request('POST', self::URL, [
                'headers' => [
                    'Authorization' => $this->token,
                    'Accept'        => 'application/json',
                ],
                'form_params' => [
                    'target'      => preg_replace('/\D+/', '', $phone) ?? '',
                    'message'     => $body,
                    'countryCode' => '62',
                ],
                'timeout'         => self::TIMEOUT,
                'connect_timeout' => 10,
                'http_errors'     => false,
                'verify'          => true,
            ]);
        } catch (Throwable) {
            return $this->failed(lang('PesanPengaturan.fonnte.network'), true);
        }

        $status = $response->getStatusCode();

        if ($status === 429) {
            return $this->failed(lang('PesanPengaturan.fonnte.busy'), true);
        }

        if ($status >= 500) {
            return $this->failed(lang('PesanPengaturan.fonnte.server'), true);
        }

        try {
            $data = json_decode((string) $response->getBody(), true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $data = null;
        }

        if (! is_array($data)) {
            return $this->failed(lang('PesanPengaturan.fonnte.badAnswer'), true);
        }

        $ok = $data['status'] ?? $data['Status'] ?? null;

        if ($ok === true && $status < 400) {
            return SendResult::sent(self::messageId($data['id'] ?? null));
        }

        $reason = is_scalar($data['reason'] ?? null) ? trim((string) $data['reason']) : '';

        if ($reason === '' && $status >= 400) {
            return $this->failed(lang('PesanPengaturan.fonnte.httpRefused', [$status]), false);
        }

        $lower = mb_strtolower($reason);

        foreach (self::REASONS as $needle => [$key, $retryable]) {
            if (str_contains($lower, $needle)) {
                return $this->failed(lang('PesanPengaturan.fonnte.' . $key), $retryable);
            }
        }

        return $this->failed(lang('PesanPengaturan.fonnte.refused', [mb_substr($reason !== '' ? $reason : '-', 0, 120)]), false);
    }

    /**
     * Fonnte answers `"id": ["80367170"]` (one id per target) or, in older answers, a single value.
     */
    private static function messageId(mixed $id): ?string
    {
        if (is_array($id)) {
            $id = reset($id);
        }

        return is_scalar($id) && (string) $id !== '' ? (string) $id : null;
    }

    /**
     * A failed result whose text can never hold the token.
     */
    private function failed(string $error, bool $retryable): SendResult
    {
        if ($this->token !== '') {
            $error = str_replace($this->token, '[disembunyikan]', $error);
        }

        return SendResult::failed($error, $retryable);
    }
}
