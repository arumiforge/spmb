<?php

declare(strict_types=1);

namespace Modules\Pesan\Services;

use Closure;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\I18n\Time;
use Modules\Pesan\Libraries\Drivers\Drivers;
use Modules\Pesan\Libraries\Drivers\WhatsAppDriver;
use Modules\Pesan\Models\NotificationModel;

/**
 * Sends due WhatsApp messages (D-125, D-158), run by `php spark pesan:kirim` every minute.
 *
 * One run: frees claims older than STALE_MINUTES (a worker that died mid-run), claims at most Pesan.batchSize due
 * messages (queued, scheduled_at and next_attempt_at passed) with one UPDATE … WHERE status = 'queued' so two
 * workers never take the same message, then sends them one by one through the connected driver with
 * Pesan.pauseSeconds between them. A retryable failure goes back to the queue after 1, 5, 15 or 60 minutes; after
 * Pesan.maxAttempts attempts, or on a final failure, the message is failed with the provider's error.
 */
final class QueueWorker
{
    /**
     * Minutes before the next attempt, by the number of failed attempts so far (1st, 2nd, 3rd, 4th and later).
     *
     * @var list<int>
     */
    public const BACKOFF = [1, 5, 15, 60];

    public const STALE_MINUTES = 10;

    private BaseConnection $db;

    /**
     * @var Closure(int): void
     */
    private Closure $pause;

    /**
     * @param Closure(int): void|null $pause waits between two messages (tests pass a no-op)
     */
    public function __construct(private ?WhatsAppDriver $driver = null, ?Closure $pause = null, ?BaseConnection $db = null)
    {
        $this->driver ??= Drivers::current();
        $this->pause = $pause ?? static function (int $seconds): void {
            if ($seconds > 0) {
                sleep($seconds);
            }
        };
        $this->db = $db ?? db_connect();
    }

    /**
     * @return array{freed: int, claimed: int, sent: int, retry: int, failed: int}
     */
    public function run(?int $limit = null): array
    {
        $count = ['freed' => 0, 'claimed' => 0, 'sent' => 0, 'retry' => 0, 'failed' => 0];

        if ($this->driver === null) {
            return $count;
        }

        $count['freed']   = $this->freeStaleClaims();
        $messages         = $this->claim(max(1, $limit ?? (int) setting('Pesan.batchSize')));
        $count['claimed'] = count($messages);
        $pause            = max(0, (int) setting('Pesan.pauseSeconds'));

        foreach (array_values($messages) as $i => $message) {
            if ($i > 0) {
                ($this->pause)($pause);
            }

            $count[$this->send($message)]++;
        }

        return $count;
    }

    /**
     * Messages left in "sending" longer than STALE_MINUTES go back to the queue.
     */
    public function freeStaleClaims(): int
    {
        $before = Time::now()->subMinutes(self::STALE_MINUTES)->toDateTimeString();

        $this->db->table('notifications')
            ->where('status', NotificationModel::SENDING)
            ->groupStart()->where('locked_at <', $before)->orWhere('locked_at', null)->groupEnd()
            ->update(['status' => NotificationModel::QUEUED, 'locked_at' => null, 'updated_at' => Time::now()->toDateTimeString()]);

        return $this->db->affectedRows();
    }

    /**
     * Minutes to wait after the given number of failed attempts.
     */
    public static function backoffMinutes(int $attempts): int
    {
        return self::BACKOFF[min(max($attempts, 1), count(self::BACKOFF)) - 1];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function claim(int $limit): array
    {
        $now = Time::now()->toDateTimeString();
        $ids = array_map('intval', array_column($this->db->table('notifications')
            ->select('id')
            ->where('status', NotificationModel::QUEUED)
            ->groupStart()->where('scheduled_at', null)->orWhere('scheduled_at <=', $now)->groupEnd()
            ->groupStart()->where('next_attempt_at', null)->orWhere('next_attempt_at <=', $now)->groupEnd()
            ->orderBy('id', 'ASC')
            ->limit($limit)
            ->get()
            ->getResultArray(), 'id'));

        if ($ids === []) {
            return [];
        }

        $this->db->table('notifications')
            ->whereIn('id', $ids)
            ->where('status', NotificationModel::QUEUED)
            ->update(['status' => NotificationModel::SENDING, 'locked_at' => $now, 'updated_at' => $now]);

        if ($this->db->affectedRows() === 0) {
            return [];
        }

        return $this->db->table('notifications')
            ->whereIn('id', $ids)
            ->where('status', NotificationModel::SENDING)
            ->where('locked_at', $now)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Sends one claimed message and stores the outcome: 'sent', 'retry' or 'failed'.
     *
     * @param array<string, mixed> $message
     */
    private function send(array $message): string
    {
        $driver   = $this->driver;
        $result   = $driver->send((string) $message['recipient_phone'], (string) $message['body']);
        $now      = Time::now();
        $attempts = (int) $message['attempts'] + 1;
        $max      = max(1, (int) setting('Pesan.maxAttempts'));
        $update   = ['attempts' => min($attempts, 255), 'driver' => $driver->name(), 'locked_at' => null, 'updated_at' => $now->toDateTimeString()];

        if ($result->ok) {
            $update += [
                'status'              => NotificationModel::SENT,
                'provider_message_id' => $result->messageId === null ? null : mb_substr($result->messageId, 0, 100),
                'sent_at'             => $now->toDateTimeString(),
                'error'               => null,
                'next_attempt_at'     => null,
            ];
            $outcome = 'sent';
        } elseif ($result->retryable && $attempts < $max) {
            $update += [
                'status'          => NotificationModel::QUEUED,
                'error'           => $result->error,
                'next_attempt_at' => $now->addMinutes(self::backoffMinutes($attempts))->toDateTimeString(),
            ];
            $outcome = 'retry';
        } else {
            $update += [
                'status'          => NotificationModel::FAILED,
                'error'           => $result->error,
                'next_attempt_at' => null,
            ];
            $outcome = 'failed';
        }

        $this->db->table('notifications')
            ->where('id', (int) $message['id'])
            ->where('status', NotificationModel::SENDING)
            ->update($update);

        return $outcome;
    }
}
