<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Auth\Roles\RoleSynchronizer;
use App\Central\Models\School;
use App\Tenancy\SchoolDatabaseManager;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

/**
 * Runs pending tenant migrations on every school database (or the given slugs), writes the roles from code
 * (D-208) and refreshes the template.
 * A school whose migration fails is reported and the others continue (D-165).
 */
#[Signature('spmb:school:migrate {slug?* : Only these schools}')]
#[Description('Run pending tenant migrations on school databases and refresh the template')]
final class MigrateSchoolsCommand extends Command
{
    public function handle(SchoolDatabaseManager $databases, RoleSynchronizer $roles): int
    {
        $databases->ensureTemplate();

        /** @var list<string> $slugs */
        $slugs = (array) $this->argument('slug');

        $schools = School::query()
            ->when($slugs !== [], fn ($query) => $query->whereIn('slug', $slugs))
            ->orderBy('slug')
            ->get();

        $failed = 0;

        foreach ($schools as $school) {
            try {
                $databases->migrate($school->getDatabaseName());
                $roles->syncSchool($school);
                $this->line("<info>migrated</info> {$school->slug}");
            } catch (Throwable $exception) {
                $failed++;
                $this->error("failed {$school->slug}: {$exception->getMessage()}");
            }
        }

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
