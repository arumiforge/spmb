<?php

declare(strict_types=1);

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Modules\Berkas\Services\UploadDrafts;
use Throwable;

/**
 * php spark spmb:bersihkan-draf — removes files uploaded in the registration form that were never
 * saved with a registration (upload drafts older than 24 hours, D-118). Run from cron every hour.
 *
 * Lives in app/Commands for the reason given in AnalitikPrune.
 */
class BersihkanDraf extends BaseCommand
{
    protected $group       = 'SPMB';
    protected $name        = 'spmb:bersihkan-draf';
    protected $description = 'Removes expired upload drafts of the registration form and their files.';
    protected $usage       = 'spmb:bersihkan-draf';

    public function run(array $params): int
    {
        if (! db_connect()->tableExists('upload_drafts')) {
            CLI::write('No upload drafts table yet; nothing to do.');

            return EXIT_SUCCESS;
        }

        try {
            $count = (new UploadDrafts())->purgeExpired();
        } catch (Throwable $e) {
            CLI::error('Cleaning failed: ' . $e->getMessage());

            return EXIT_ERROR;
        }

        CLI::write(sprintf('Removed %d expired upload drafts.', $count), 'green');

        return EXIT_SUCCESS;
    }
}
