<?php

declare(strict_types=1);

namespace App\Central\Domains\Cloudflare;

use App\Platform\Settings\Contracts\PlatformSettings;
use Illuminate\Contracts\Config\Repository as Config;

/**
 * The Cloudflare account the platform automates (D-166, D-220), read from the platform settings
 * `platform.cloudflare.{token,account_id,tunnel_id}` (the token from the server env only). With the fake client
 * (`services.cloudflare.fake`, local and testing only) missing values get placeholders, so a browser test can
 * connect domains without a real account.
 */
final readonly class CloudflareConfig
{
    public const string TUNNEL_SUFFIX = '.cfargotunnel.com';

    public function __construct(
        private PlatformSettings $settings,
        private Config $config,
    ) {}

    public function configured(): bool
    {
        return $this->token() !== '' && $this->accountId() !== '' && $this->tunnelId() !== '';
    }

    public function token(): string
    {
        return $this->value('platform.cloudflare.token', 'fake-token');
    }

    public function accountId(): string
    {
        return $this->value('platform.cloudflare.account_id', 'fake-account');
    }

    public function tunnelId(): string
    {
        return $this->value('platform.cloudflare.tunnel_id', 'fake-tunnel');
    }

    /**
     * The CNAME target of the tunnel, `<tunnel id>.cfargotunnel.com`, or null when no tunnel is set.
     */
    public function tunnelTarget(): ?string
    {
        $tunnel = $this->tunnelId();

        return $tunnel === '' ? null : mb_strtolower($tunnel).self::TUNNEL_SUFFIX;
    }

    /**
     * The tunnel service of the app set in `services.cloudflare.origin`, or null (copy it from the central host).
     */
    public function origin(): ?string
    {
        $origin = $this->config->get('services.cloudflare.origin');

        return is_string($origin) && trim($origin) !== '' ? trim($origin) : null;
    }

    public function timeout(): int
    {
        $timeout = $this->config->get('services.cloudflare.timeout', 15);

        return is_numeric($timeout) ? max(1, (int) $timeout) : 15;
    }

    public static function fakeEnabled(Config $config, string $environment): bool
    {
        return $config->get('services.cloudflare.fake') === true && in_array($environment, ['local', 'testing'], true);
    }

    private function value(string $key, string $placeholder): string
    {
        $value = $this->settings->get($key);
        $value = is_string($value) ? trim($value) : '';

        if ($value === '' && self::fakeEnabled($this->config, (string) app()->environment())) {
            return $placeholder;
        }

        return $value;
    }
}
