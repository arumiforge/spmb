<?php

declare(strict_types=1);

namespace Modules\Pesan\Services;

use CodeIgniter\I18n\Time;
use Modules\Pesan\Libraries\Drivers\Drivers;
use Modules\Pesan\Models\NotificationEventModel;
use Modules\Pesan\Models\NotificationModel;

/**
 * Fonnte's message-status webhook (D-157): `POST /pesan/webhook/fonnte/<secret>` with JSON (or form fields)
 * device, id, stateid, status, state.
 *
 * A call is refused (nothing stored) while the module is off, the driver is not Fonnte, the secret is empty or
 * wrong, or the payload names another device than Pesan.fonnteDevice. Every accepted call is stored raw in
 * notification_events, with the message it matched by provider id (or null). The status moves a message only
 * forward along NotificationModel::RANK, so a late "sent" never undoes "read".
 */
final class WebhookService
{
    public const PROVIDER = 'fonnte';

    /**
     * Fonnte status/state words => our status. Words not listed (pending, process…) are logged only.
     *
     * @var array<string, string>
     */
    public const STATUS_MAP = [
        'sent'      => NotificationModel::SENT,
        'terkirim'  => NotificationModel::SENT,
        'success'   => NotificationModel::SENT,
        'delivered' => NotificationModel::DELIVERED,
        'received'  => NotificationModel::DELIVERED,
        'diterima'  => NotificationModel::DELIVERED,
        'read'      => NotificationModel::READ,
        'dibaca'    => NotificationModel::READ,
        'seen'      => NotificationModel::READ,
        'played'    => NotificationModel::READ,
        'failed'    => NotificationModel::FAILED,
        'fail'      => NotificationModel::FAILED,
        'gagal'     => NotificationModel::FAILED,
        'invalid'   => NotificationModel::FAILED,
        'expired'   => NotificationModel::FAILED,
        'error'     => NotificationModel::FAILED,
    ];

    /**
     * True when a call with $secret and $payload may be stored.
     *
     * @param array<string, mixed> $payload
     */
    public function accepts(string $secret, array $payload): bool
    {
        if (! service('modules')->isEnabled('Pesan') || (string) setting('Pesan.driver') !== Drivers::FONNTE) {
            return false;
        }

        $expected = (string) setting('Pesan.webhookSecret');

        if ($expected === '' || $secret === '' || ! hash_equals($expected, $secret)) {
            return false;
        }

        $device = self::digits($payload['device'] ?? null);

        return $device === '' || hash_equals(self::digits(setting('Pesan.fonnteDevice')), $device);
    }

    /**
     * Stores an accepted call and moves the message forward. Returns the matched notification id or null.
     *
     * @param array<string, mixed> $payload
     */
    public function handle(array $payload): ?int
    {
        $providerId = self::word($payload['id'] ?? null, false);
        $words      = [self::word($payload['state'] ?? null), self::word($payload['status'] ?? null)];
        $event      = '';
        $target     = null;

        // "state" is the finer one (delivered, read); "status" the coarse one (sent, invalid, expired).
        foreach ($words as $word) {
            if ($word !== '' && isset(self::STATUS_MAP[$word])) {
                $event  = $word;
                $target = self::STATUS_MAP[$word];
                break;
            }
        }

        if ($event === '') {
            $event = $words[0] !== '' ? $words[0] : ($words[1] !== '' ? $words[1] : 'unknown');
        }

        $notifications = model(NotificationModel::class, false);
        $message       = $providerId === '' ? null : $notifications->findByProviderId(self::PROVIDER, $providerId);
        $now           = Time::now()->toDateTimeString();

        model(NotificationEventModel::class, false)->insert([
            'notification_id' => $message === null ? null : (int) $message['id'],
            'provider'        => self::PROVIDER,
            'event'           => mb_substr($event, 0, 30),
            'raw'             => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR),
            'received_at'     => $now,
        ]);

        if ($message !== null && $target !== null) {
            $this->move($message, $target, $event, $now);
        }

        return $message === null ? null : (int) $message['id'];
    }

    /**
     * Applies $target when it ranks above the current status; fills sent_at, delivered_at and read_at.
     *
     * @param array<string, mixed> $message
     */
    private function move(array $message, string $target, string $word, string $now): void
    {
        $current = (string) $message['status'];

        // A failure reported after "sent" (accepted by the provider, not yet delivered) still counts, so staff
        // can send it again (D-159); after delivered or read it is only logged.
        $lateFailure = $target === NotificationModel::FAILED && $current === NotificationModel::SENT;

        if (! $lateFailure && (NotificationModel::RANK[$target] ?? -1) <= (NotificationModel::RANK[$current] ?? -1)) {
            return;
        }

        $data = ['status' => $target];

        if ($target === NotificationModel::FAILED) {
            $data['error'] = lang('PesanPengaturan.fonnte.statusFailed', [$word]);
        } else {
            $data['error'] = null;

            if (($message['sent_at'] ?? null) === null) {
                $data['sent_at'] = $now;
            }

            if (in_array($target, [NotificationModel::DELIVERED, NotificationModel::READ], true) && ($message['delivered_at'] ?? null) === null) {
                $data['delivered_at'] = $now;
            }

            if ($target === NotificationModel::READ && ($message['read_at'] ?? null) === null) {
                $data['read_at'] = $now;
            }
        }

        model(NotificationModel::class, false)->update((int) $message['id'], $data);
    }

    private static function digits(mixed $value): string
    {
        return is_scalar($value) ? (string) preg_replace('/\D+/', '', (string) $value) : '';
    }

    private static function word(mixed $value, bool $lower = true): string
    {
        if (is_array($value)) {
            $value = reset($value);
        }

        if (! is_scalar($value) || is_bool($value)) {
            return '';
        }

        $text = mb_substr(trim((string) $value), 0, 100);

        return $lower ? mb_strtolower($text) : $text;
    }
}
