<?php

declare(strict_types=1);

namespace Modules\Pesan\Services;

use Modules\Pendaftaran\Services\WhatsAppLinks;
use Modules\Pesan\Libraries\Drivers\Drivers;
use Modules\Pesan\Libraries\SecretBox;
use RuntimeException;
use SensitiveParameter;

/**
 * The provider part of the Pesan settings (Pengaturan → Layanan WhatsApp, Super Admin, D-157): driver, the
 * encrypted Fonnte token with its 4-character hint, the device number, the send pace and the webhook secret.
 * The token value never leaves this class except to SecretBox; audits record only that it changed.
 */
final class ProviderSettings
{
    public const TOKEN_MAX = 200;

    /**
     * Setting => [min, max].
     *
     * @var array<string, array{0: int, 1: int}>
     */
    public const LIMITS = [
        'batchSize'    => [1, 200],
        'pauseSeconds' => [0, 60],
        'maxAttempts'  => [1, 10],
    ];

    /**
     * 'none', 'fake', 'fonnte' (usable token) or 'fonnte_no_token'.
     */
    public static function status(): string
    {
        $driver = (string) setting('Pesan.driver');

        return match ($driver) {
            Drivers::FAKE   => 'fake',
            Drivers::FONNTE => SecretBox::open((string) setting('Pesan.fonnteToken')) !== null ? 'fonnte' : 'fonnte_no_token',
            default         => 'none',
        };
    }

    public static function webhookUrl(): ?string
    {
        $secret = (string) setting('Pesan.webhookSecret');

        return $secret === '' ? null : site_url('pesan/webhook/fonnte/' . $secret);
    }

    /**
     * Checks and saves the form. Returns the field errors (empty on success) and whether anything changed.
     *
     * @param array<string, mixed> $input driver, token, device, batchSize, pauseSeconds, maxAttempts
     *
     * @return array{0: array<string, string>, 1: bool}
     */
    public function save(#[SensitiveParameter] array $input): array
    {
        $driver = self::text($input['driver'] ?? '');
        $token  = trim(self::text($input['token'] ?? ''));
        $device = trim(self::text($input['device'] ?? ''));
        $errors = [];
        $values = ['driver' => $driver];

        if (! in_array($driver, Drivers::ALL, true)) {
            $errors['driver'] = lang('PesanPengaturan.provider.driverInvalid');
        }

        if (mb_strlen($token) > self::TOKEN_MAX || preg_match('/\s/', $token) === 1) {
            $errors['token'] = lang('PesanPengaturan.provider.tokenTooLong');
        } elseif ($driver === Drivers::FONNTE && $token === '' && (string) setting('Pesan.fonnteToken') === '') {
            $errors['token'] = lang('PesanPengaturan.provider.tokenRequired');
        } elseif ($token !== '' && ! SecretBox::available()) {
            $errors['token'] = lang('PesanPengaturan.provider.noEncryptionKey');
        }

        if ($device === '') {
            $values['fonnteDevice'] = '';

            if ($driver === Drivers::FONNTE) {
                $errors['device'] = lang('PesanPengaturan.provider.deviceInvalid');
            }
        } else {
            $normal = WhatsAppLinks::normalise($device);

            if ($normal === null) {
                $errors['device'] = lang('PesanPengaturan.provider.deviceInvalid');
            }

            $values['fonnteDevice'] = (string) $normal;
        }

        foreach (self::LIMITS as $key => [$min, $max]) {
            $raw = trim(self::text($input[$key] ?? ''));

            if (preg_match('/\A\d{1,4}\z/', $raw) !== 1 || (int) $raw < $min || (int) $raw > $max) {
                $errors[$key] = lang('PesanPengaturan.provider.numberBetween', [$min, $max]);
            }

            $values[$key] = (int) $raw;
        }

        if ($errors !== []) {
            return [$errors, false];
        }

        $old = [];
        $new = [];

        foreach ($values as $key => $value) {
            $current = setting('Pesan.' . $key);

            if ($current !== $value) {
                $old[$key] = $current;
                $new[$key] = $value;
                setting('Pesan.' . $key, $value);
            }
        }

        if ($token !== '' && $token !== SecretBox::open((string) setting('Pesan.fonnteToken'))) {
            try {
                setting('Pesan.fonnteToken', SecretBox::seal($token));
            } catch (RuntimeException) {
                return [['token' => lang('PesanPengaturan.provider.noEncryptionKey')], false];
            }

            setting('Pesan.fonnteTokenHint', SecretBox::hint($token));
            $old['token'] = '-';
            $new['token'] = lang('PesanPengaturan.provider.changed');
        }

        if ((string) setting('Pesan.webhookSecret') === '') {
            setting('Pesan.webhookSecret', self::newSecret());
        }

        if ($new !== []) {
            service('audit')->log('notification_provider_updated', 'settings', 'Pesan', $old, $new, lang('PesanPengaturan.provider.audit'));
        }

        return [[], $new !== []];
    }

    /**
     * Forgets the token (and its hint). Returns false when none was saved.
     */
    public function removeToken(): bool
    {
        if ((string) setting('Pesan.fonnteToken') === '' && (string) setting('Pesan.fonnteTokenHint') === '') {
            return false;
        }

        setting('Pesan.fonnteToken', '');
        setting('Pesan.fonnteTokenHint', '');
        service('audit')->log('notification_provider_updated', 'settings', 'Pesan', ['token' => lang('PesanPengaturan.provider.changed')], ['token' => '-'], lang('PesanPengaturan.provider.auditToken'));

        return true;
    }

    /**
     * A new webhook secret: the old address stops working at once. The secret itself is not audited.
     */
    public function rotateWebhook(): void
    {
        setting('Pesan.webhookSecret', self::newSecret());
        service('audit')->log('notification_provider_updated', 'settings', 'Pesan', null, ['webhook' => lang('PesanPengaturan.provider.changed')], lang('PesanPengaturan.provider.auditWebhook'));
    }

    public static function newSecret(): string
    {
        return bin2hex(random_bytes(16));
    }

    private static function text(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }
}
