<?php

declare(strict_types=1);

namespace Modules\Pesan\Models;

use CodeIgniter\Model;

/**
 * Queued and sent WhatsApp messages (table notifications, D-125, D-158): the queue and the delivery log in one.
 * queued → sending → sent → delivered → read, or failed (after Config\Pesan::$maxAttempts, or a final error).
 * dedupe_key is unique: the same template + registration + event is queued once. Shared interface of stage 14.
 */
class NotificationModel extends Model
{
    public const QUEUED    = 'queued';
    public const SENDING   = 'sending';
    public const SENT      = 'sent';
    public const DELIVERED = 'delivered';
    public const READ      = 'read';
    public const FAILED    = 'failed';

    /**
     * Status => Indonesian label.
     *
     * @var array<string, string>
     */
    public const STATUSES = [
        self::QUEUED    => 'Menunggu dikirim',
        self::SENDING   => 'Sedang dikirim',
        self::SENT      => 'Terkirim',
        self::DELIVERED => 'Sampai',
        self::READ      => 'Dibaca',
        self::FAILED    => 'Gagal',
    ];

    /**
     * Order of the delivery states: a webhook never moves a message back (read stays read).
     *
     * @var array<string, int>
     */
    public const RANK = [
        self::QUEUED    => 0,
        self::SENDING   => 1,
        self::FAILED    => 2,
        self::SENT      => 3,
        self::DELIVERED => 4,
        self::READ      => 5,
    ];

    protected $table          = 'notifications';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = false;
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'batch_id', 'template_id', 'registration_id', 'recipient_phone', 'payload', 'body', 'status', 'attempts',
        'dedupe_key', 'driver', 'provider_message_id', 'error', 'scheduled_at', 'next_attempt_at', 'locked_at',
        'sent_at', 'delivered_at', 'read_at', 'created_by',
    ];

    /**
     * sha256 of template + registration + event: one message per child per template and event. Manual send-outs
     * pass the batch id as the event, so sending the same template again later is a new message.
     */
    public static function dedupeKey(int|string|null $templateId, int|string|null $registrationId, string $event): string
    {
        return hash('sha256', ($templateId ?? '-') . '|' . ($registrationId ?? '-') . '|' . $event);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByProviderId(string $provider, string $messageId): ?array
    {
        $row = $this->where('driver', $provider)->where('provider_message_id', $messageId)->first();

        return is_array($row) ? $row : null;
    }
}
