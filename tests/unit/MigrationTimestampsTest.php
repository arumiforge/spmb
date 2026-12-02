<?php

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Every migration has its own timestamp, so the run order never depends on file names
 * (D-114: parallel branches must not pick the same "round" time). Pairs that already ran on
 * production keep their names: renaming them would run them again.
 *
 * @internal
 */
final class MigrationTimestampsTest extends CIUnitTestCase
{
    private const KNOWN_DUPLICATES = [
        '2026-11-24-130000',
        '2026-11-25-150000',
        '2026-11-25-170000',
    ];

    public function testTimestampsAreUnique(): void
    {
        $files = array_merge(
            glob(APPPATH . 'Database/Migrations/*.php') ?: [],
            glob(APPPATH . 'Modules/*/Database/Migrations/*.php') ?: [],
        );
        $this->assertNotEmpty($files);

        $seen = [];

        foreach ($files as $file) {
            $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}-\d{6}_\w+\.php$/', basename($file));
            $seen[substr(basename($file), 0, 17)][] = str_replace(APPPATH, 'app/', $file);
        }

        $duplicates = array_filter($seen, static fn (array $paths): bool => count($paths) > 1);
        $new        = array_diff_key($duplicates, array_flip(self::KNOWN_DUPLICATES));

        $this->assertSame([], $new, 'Two migrations share a timestamp; give the new one its own.');
    }
}
