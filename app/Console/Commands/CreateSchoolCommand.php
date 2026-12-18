<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Auth\Roles\RoleSynchronizer;
use App\Central\Models\Domain;
use App\Central\Models\School;
use App\Enums\SchoolStatus;
use App\Platform\Presets\Exceptions\InvalidPreset;
use App\Platform\Presets\PresetLoader;
use App\Tenancy\SchoolDatabaseManager;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Provisions a school: central row, database cloned from the template, pending tenant migrations, domains and
 * optionally a preset (D-186; checked before anything is created), and (later, R5) the Super Admin invitation.
 * Output is for operators (English).
 */
#[Signature('spmb:school:create {slug : Lower case letters, digits and dashes} {name : Display name of the school} {--domain=* : Host name(s); the first is primary} {--preset= : Preset to apply (name or path), see spmb:preset:apply}')]
#[Description('Create a school: central row, database from the template, migrations and domains')]
final class CreateSchoolCommand extends Command
{
    public function handle(SchoolDatabaseManager $databases, PresetLoader $presets, RoleSynchronizer $roles): int
    {
        $slug = $this->stringArgument('slug');
        $name = trim($this->stringArgument('name'));

        /** @var list<string> $domainOption */
        $domainOption = (array) $this->option('domain');
        $hosts = array_values(array_unique(array_map(Domain::normalizeHost(...), $domainOption)));

        if (! SchoolDatabaseManager::isValidSlug($slug)) {
            $this->error("Invalid slug [{$slug}]: use lower case letters, digits and single dashes (max ".SchoolDatabaseManager::SLUG_MAX_LENGTH.').');

            return self::FAILURE;
        }

        if ($name === '') {
            $this->error('The school name is empty.');

            return self::FAILURE;
        }

        foreach ($hosts as $host) {
            if (preg_match('/^(?=.{1,253}$)([a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)(\.[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)*$/', $host) !== 1) {
                $this->error("Invalid host [{$host}].");

                return self::FAILURE;
            }

            if (Domain::query()->where('host', $host)->exists()) {
                $this->error("Host [{$host}] already belongs to a school.");

                return self::FAILURE;
            }
        }

        $preset = $this->option('preset');
        $preset = is_string($preset) && $preset !== '' ? $preset : null;

        if ($preset !== null) {
            try {
                $presets->load($preset);
            } catch (InvalidPreset $exception) {
                $this->error($exception->getMessage());

                return self::FAILURE;
            }
        }

        if (School::query()->where('slug', $slug)->exists()) {
            $this->error("A school with slug [{$slug}] already exists.");

            return self::FAILURE;
        }

        $database = $databases->databaseNameFor($slug);

        if ($databases->exists($database)) {
            $this->error("Database [{$database}] already exists; refusing to overwrite it.");

            return self::FAILURE;
        }

        $databases->ensureTemplate();

        $school = School::query()->create([
            'slug' => $slug,
            'name' => $name,
            'status' => SchoolStatus::Active,
            'database_name' => $database,
        ]);

        try {
            $databases->create($database);
            $databases->migrate($database);
            $roles->syncSchool($school);

            foreach ($hosts as $index => $host) {
                $school->domains()->create(['host' => $host, 'is_primary' => $index === 0]);
            }
        } catch (Throwable $exception) {
            $school->delete();
            $databases->drop($database);

            throw $exception;
        }

        $this->info("School [{$slug}] created (id {$school->id}, database {$database}).");

        foreach ($hosts as $host) {
            $this->line("  host: {$host}");
        }

        if ($preset !== null && $this->call('spmb:preset:apply', ['preset' => $preset, '--school' => [$slug]]) !== self::SUCCESS) {
            $this->error("School [{$slug}] was created, but preset [{$preset}] was not applied; run spmb:preset:apply again.");

            return self::FAILURE;
        }

        // TODO(R5): send the Super Admin invitation by email.
        $this->warn('Invite Super Admin: TODO R5');
        Log::info('School created; invite Super Admin: TODO R5', ['school_id' => $school->id, 'slug' => $slug]);

        return self::SUCCESS;
    }

    private function stringArgument(string $key): string
    {
        $value = $this->argument($key);

        return is_string($value) ? $value : '';
    }
}
