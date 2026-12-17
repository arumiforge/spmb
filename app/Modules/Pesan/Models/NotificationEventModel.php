<?php

declare(strict_types=1);

namespace Modules\Pesan\Models;

use CodeIgniter\Model;

/**
 * Webhook log (table notification_events): every accepted provider call, raw, with the message it matched (or
 * null). Calls that fail verification are not stored. Shared interface of overhaul stage 14.
 */
class NotificationEventModel extends Model
{
    protected $table          = 'notification_events';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = false;
    protected $useTimestamps  = false;
    protected $allowedFields  = ['notification_id', 'provider', 'event', 'raw', 'received_at'];
}
