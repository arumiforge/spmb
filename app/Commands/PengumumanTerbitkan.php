<?php

declare(strict_types=1);

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Modules\Pengumuman\Services\ResultPublisher;
use Throwable;

/**
 * php spark pengumuman:terbitkan — marks approved announcements whose publish time has passed as published,
 * publishes their attached results and sets registrations.result_status (D-156). Visibility never waits for
 * this command; it keeps statuses and the status page summary in step. Run hourly by `spmb tasks <env>`.
 *
 * Lives in app/Commands for the same reason as analitik:prune.
 */
class PengumumanTerbitkan extends BaseCommand
{
    protected $group       = 'SPMB';
    protected $name        = 'pengumuman:terbitkan';
    protected $description = 'Marks due announcements published and publishes their admission results.';
    protected $usage       = 'pengumuman:terbitkan';

    public function run(array $params): int
    {
        if (! db_connect()->tableExists('announcements')) {
            CLI::write('The announcements table does not exist yet; nothing to do.', 'yellow');

            return EXIT_SUCCESS;
        }

        try {
            $count = (new ResultPublisher())->publishDue();
        } catch (Throwable $e) {
            CLI::error('Publishing failed: ' . $e->getMessage());

            return EXIT_ERROR;
        }

        CLI::write(sprintf('Published %d announcements and %d results.', $count['announcements'], $count['results']), 'green');

        return EXIT_SUCCESS;
    }
}
