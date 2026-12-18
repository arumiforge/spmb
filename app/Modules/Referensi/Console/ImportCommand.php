<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Console;

use App\Modules\Referensi\Import\BundledLists;
use App\Modules\Referensi\Import\InvalidBundle;
use App\Modules\Referensi\Import\ReferenceImport;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Loads the bundled reference lists into the shared reference database (rewrite plan §6.3, D-058, D-111, D-211):
 * regions, then SD/MI. Each list is skipped while its version is loaded; a list that does not match its manifest is
 * refused. Output is for operators (English).
 */
#[Signature('referensi:import {--only= : Only one list: wilayah or sekolah-sd-mi} {--force : Load again even when this version is already loaded} {--path= : Folder with the lists (default database/reference)}')]
#[Description('Import the bundled region and SD/MI lists into the reference database')]
final class ImportCommand extends Command
{
    public function handle(ReferenceImport $import): int
    {
        $only = $this->option('only');
        $datasets = [BundledLists::WILAYAH, BundledLists::SCHOOLS];

        if (is_string($only) && $only !== '') {
            if (! in_array($only, $datasets, true)) {
                $this->error(sprintf('Unknown list [%s]: use %s.', $only, implode(' or ', $datasets)));

                return self::FAILURE;
            }

            $datasets = [$only];
        }

        $path = $this->option('path');
        $path = rtrim(is_string($path) && $path !== '' ? $path : database_path('reference'), '/');

        if (! is_dir($path)) {
            $this->error("The folder [{$path}] does not exist.");

            return self::FAILURE;
        }

        $started = microtime(true);

        try {
            $results = $import->run(new BundledLists($path), $datasets, (bool) $this->option('force'), function (string $line): void {
                $this->line($line);
            });
        } catch (InvalidBundle $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        foreach ($results as $dataset => $result) {
            if ($result['skipped']) {
                continue;
            }

            $this->info(sprintf('%s %s: %s.', $dataset, $result['version'], implode(', ', array_map(
                static fn (string $key, int $count): string => sprintf('%s %s', number_format($count), $key),
                array_keys($result['counts']),
                $result['counts'],
            ))));
        }

        $this->line(sprintf('Done in %.1f s.', microtime(true) - $started));

        return self::SUCCESS;
    }
}
