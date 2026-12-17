<?php

declare(strict_types=1);

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Modules\Pesan\Services\QueueWorker;
use Throwable;

/**
 * php spark pesan:kirim [--batas N] — sends due WhatsApp messages from the queue (D-125, D-158): at most
 * Pesan.batchSize (or N) per run, with Pesan.pauseSeconds between them, retries with backoff and frees stale
 * claims. Run every minute by `spmb pesan <env>` and hourly by `spmb tasks <env>`. Without a connected provider it
 * does nothing.
 *
 * Lives in app/Commands for the same reason as analitik:prune.
 */
class PesanKirim extends BaseCommand
{
    protected $group       = 'SPMB';
    protected $name        = 'pesan:kirim';
    protected $description = 'Sends due WhatsApp messages from the queue.';
    protected $usage       = 'pesan:kirim [--batas N]';
    protected $options     = ['--batas' => 'Messages to send in this run (default: Pesan.batchSize).'];

    public function run(array $params): int
    {
        if (! db_connect()->tableExists('notifications')) {
            CLI::write('The notifications table does not exist yet; nothing to do.', 'yellow');

            return EXIT_SUCCESS;
        }

        $limit = $params['batas'] ?? CLI::getOption('batas');
        $limit = is_numeric($limit) && (int) $limit > 0 ? (int) $limit : null;

        try {
            $count = (new QueueWorker())->run($limit);
        } catch (Throwable $e) {
            CLI::error('Sending failed: ' . $e->getMessage());

            return EXIT_ERROR;
        }

        CLI::write(sprintf(
            'Sent %d, retry later %d, failed %d, freed %d stale.',
            $count['sent'],
            $count['retry'],
            $count['failed'],
            $count['freed'],
        ), 'green');

        return EXIT_SUCCESS;
    }
}
