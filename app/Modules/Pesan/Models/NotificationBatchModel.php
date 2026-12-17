<?php

declare(strict_types=1);

namespace Modules\Pesan\Models;

use CodeIgniter\Model;

/**
 * One send-out (table notification_batches, D-158): a "Kirim" on Kirim Pesan, or the messages of one automatic
 * event. `audience` keeps the filters or picked registration ids as chosen. Shared interface of stage 14.
 */
class NotificationBatchModel extends Model
{
    public const MANUAL = 'manual';
    public const EVENT  = 'event';

    protected $table          = 'notification_batches';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = false;
    protected $useTimestamps  = true;
    protected $allowedFields  = ['template_id', 'kind', 'event', 'title', 'audience', 'total', 'skipped', 'scheduled_at', 'created_by'];
}
