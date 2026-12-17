<?php

declare(strict_types=1);

namespace Modules\Pesan\Models;

use CodeIgniter\Model;

/**
 * WhatsApp templates (table notification_templates, D-158). `event` names the automatic hook that uses the
 * template (registration_received, result_published) or is null for templates picked on Kirim Pesan. A hook
 * queues messages only while its template is active. Shared interface of overhaul stage 14 (coordinator).
 */
class NotificationTemplateModel extends Model
{
    public const EVENT_REGISTRATION = 'registration_received';
    public const EVENT_RESULT       = 'result_published';

    /**
     * Event code => Indonesian label.
     *
     * @var array<string, string>
     */
    public const EVENTS = [
        self::EVENT_REGISTRATION => 'Pendaftaran diterima',
        self::EVENT_RESULT       => 'Hasil seleksi terbit',
    ];

    public const BODY_MAX = 1000;

    protected $table          = 'notification_templates';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = ['code', 'channel', 'name', 'body', 'event', 'provider_template_name', 'is_active'];

    /**
     * The active template of an automatic event, or null (then the hook queues nothing).
     *
     * @return array<string, mixed>|null
     */
    public function activeFor(string $event): ?array
    {
        $row = $this->where('event', $event)->where('is_active', 1)->orderBy('id')->first();

        return is_array($row) ? $row : null;
    }

    /**
     * Active templates for Kirim Pesan (manual ones first, then the event ones), by name.
     *
     * @return list<array<string, mixed>>
     */
    public function activeList(): array
    {
        return $this->where('is_active', 1)->orderBy('event IS NULL', 'DESC', false)->orderBy('name')->findAll();
    }
}
