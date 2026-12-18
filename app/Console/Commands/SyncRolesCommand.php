<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Auth\Roles\RoleSynchronizer;
use App\Central\Models\School;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

/**
 * Writes the school roles and permissions from code into every school database (or the given schools) (D-208).
 * A school that fails is reported and the others continue.
 */
#[Signature('spmb:roles:sync {--school=* : Only these school slugs}')]
#[Description('Write the school roles and permissions from code into the school databases')]
final class SyncRolesCommand extends Command
{
    public function handle(RoleSynchronizer $synchronizer): int
    {
        /** @var list<string> $slugs */
        $slugs = (array) $this->option('school');

        $schools = School::query()
            ->when($slugs !== [], fn ($query) => $query->whereIn('slug', $slugs))
            ->orderBy('slug')
            ->get();

        if ($slugs !== [] && $schools->count() !== count(array_unique($slugs))) {
            $missing = array_diff($slugs, $schools->map(fn (School $school): string => $school->slug)->all());
            $this->error('Unknown school(s): '.implode(', ', $missing));

            return self::FAILURE;
        }

        $failed = 0;

        foreach ($schools as $school) {
            try {
                $result = $synchronizer->syncSchool($school);
                $this->line("<info>synced</info> {$school->slug}: {$result['roles']} roles, {$result['permissions']} permissions");

                if ($result['unknown_roles'] !== [] || $result['unknown_permissions'] !== []) {
                    $this->warn('  not in code (kept): '.implode(', ', [...$result['unknown_roles'], ...$result['unknown_permissions']]));
                }
            } catch (Throwable $exception) {
                $failed++;
                $this->error("failed {$school->slug}: {$exception->getMessage()}");
            }
        }

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
