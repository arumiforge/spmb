<?php

declare(strict_types=1);

namespace App\Platform\Security\Turnstile;

use App\Platform\Settings\Contracts\PlatformSettings;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Support\Facades\Log;
use Override;

/**
 * Turnstile through Cloudflare's siteverify endpoint (D-240) with the platform secret `platform.turnstile.secret_key`.
 * Fails closed: no secret, a network error, a timeout (`services.turnstile.timeout` seconds) or an unexpected answer
 * count as a failed check. The token and secret are never logged. Stateless (Octane-safe).
 */
final readonly class CloudflareTurnstileVerifier implements TurnstileVerifier
{
    public const string ENDPOINT = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    /** Cloudflare refuses longer tokens. */
    private const int MAX_TOKEN_LENGTH = 2048;

    public function __construct(
        private Http $http,
        private PlatformSettings $settings,
        private Config $config,
    ) {}

    #[Override]
    public function verify(string $token, ?string $ip = null): bool
    {
        $secret = $this->settings->get('platform.turnstile.secret_key');

        if ($token === '' || strlen($token) > self::MAX_TOKEN_LENGTH || ! is_string($secret) || $secret === '') {
            return false;
        }

        try {
            $response = $this->http->asForm()
                ->timeout($this->timeout())
                ->post(self::ENDPOINT, array_filter([
                    'secret' => $secret,
                    'response' => $token,
                    'remoteip' => $ip,
                ], fn (?string $value): bool => $value !== null && $value !== ''));
        } catch (ConnectionException) {
            Log::warning('Turnstile check could not reach Cloudflare.');

            return false;
        }

        if (! $response->successful()) {
            Log::warning('Turnstile check failed with HTTP '.$response->status().'.');

            return false;
        }

        return $response->json('success') === true;
    }

    private function timeout(): int
    {
        $timeout = $this->config->get('services.turnstile.timeout', 5);

        return is_numeric($timeout) ? max(1, (int) $timeout) : 5;
    }
}
