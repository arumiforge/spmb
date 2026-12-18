<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Central\Models\Domain;
use App\Central\Models\School;
use App\Central\Schools\Provisioning\Models\ProvisioningStepRecord;
use App\Central\Schools\Provisioning\NewSchool;
use App\Central\Schools\Provisioning\Provisioner;
use App\Central\Schools\Provisioning\StepStatus;
use App\Platform\Plans\Models\Plan;
use App\Platform\Presets\Exceptions\InvalidPreset;
use App\Platform\Presets\PresetLoader;
use App\Tenancy\DomainSchoolFinder;
use App\Tenancy\SchoolDatabaseManager;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Provisions a school with the same Provisioner as the central panel's wizard (D-219), synchronously: central row,
 * database cloned from the template, pending tenant migrations, roles, plan, preset, domains and optionally the
 * Super Admin with an invitation email. Everything is checked before anything is created. Output is for operators
 * (English); the Super Admin's temporary password is printed once and not kept.
 */
#[Signature('spmb:school:create {slug : Lower case letters, digits and dashes} {name : Display name of the school} {--domain=* : Host name(s); the first is primary} {--preset= : Preset to apply (name or path), see spmb:preset:apply} {--plan= : Plan code} {--admin-email= : Email of the first Super Admin (gets an invitation)} {--admin-name= : Name of the first Super Admin}')]
#[Description('Create a school: central row, database from the template, migrations, domains and Super Admin')]
final class CreateSchoolCommand extends Command
{
    public function handle(SchoolDatabaseManager $databases, PresetLoader $presets, DomainSchoolFinder $finder, Provisioner $provisioner): int
    {
        $slug = $this->stringArgument('slug');
        $name = trim($this->stringArgument('name'));

        /** @var list<string> $domainOption */
        $domainOption = (array) $this->option('domain');
        $adminEmail = $this->stringOption('admin-email');
        $input = new NewSchool(
            slug: $slug,
            name: $name,
            hosts: $domainOption,
            preset: $this->stringOption('preset'),
            adminName: $this->stringOption('admin-name') ?? $adminEmail,
            adminEmail: $adminEmail,
        );

        if (! SchoolDatabaseManager::isValidSlug($slug)) {
            $this->error("Invalid slug [{$slug}]: use lower case letters, digits and single dashes (max ".SchoolDatabaseManager::SLUG_MAX_LENGTH.').');

            return self::FAILURE;
        }

        if ($name === '') {
            $this->error('The school name is empty.');

            return self::FAILURE;
        }

        foreach ($input->hosts as $host) {
            if (! NewSchool::isValidHost($host) || $finder->isCentralHost($host)) {
                $this->error("Invalid host [{$host}].");

                return self::FAILURE;
            }

            if (Domain::query()->where('host', $host)->exists()) {
                $this->error("Host [{$host}] already belongs to a school.");

                return self::FAILURE;
            }
        }

        if ($adminEmail !== null && filter_var($adminEmail, FILTER_VALIDATE_EMAIL) === false) {
            $this->error("Invalid Super Admin email [{$adminEmail}].");

            return self::FAILURE;
        }

        if ($input->preset !== null) {
            try {
                $presets->load($input->preset);
            } catch (InvalidPreset $exception) {
                $this->error($exception->getMessage());

                return self::FAILURE;
            }
        }

        $planCode = $this->stringOption('plan');

        if ($planCode !== null) {
            $plan = Plan::query()->where('code', $planCode)->first();

            if (! $plan instanceof Plan) {
                $this->error("Unknown plan [{$planCode}].");

                return self::FAILURE;
            }

            $input = new NewSchool($input->slug, $input->name, $input->hosts, $input->preset, $input->adminName, $input->adminEmail, $plan->id);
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

        $run = $provisioner->start($input);

        $done = $provisioner->run($run, function (ProvisioningStepRecord $step): void {
            if ($step->status === StepStatus::Failed) {
                $this->error("  {$step->key}: failed: {$step->error}");

                return;
            }

            $this->line("  {$step->key}: {$step->message}");
        });

        $run->refresh();

        if (! $done) {
            $this->error("Provisioning of school [{$slug}] stopped at step [{$run->current_step}]. Fix the cause and retry it from the central panel (/sekolah/{$slug}).");

            return self::FAILURE;
        }

        $this->info("School [{$slug}] created (id {$run->school_id}, database {$database}).");

        foreach ($input->hosts as $host) {
            $this->line("  host: {$host}");
        }

        $password = $run->temporary_password;

        if ($password !== null) {
            // Shown once on the console and not kept: the operator hands it over.
            $run->forceFill(['temporary_password' => null, 'password_revealed_at' => now()])->save();
            $this->warn("Super Admin {$adminEmail}: temporary password {$password} (shown once; must be changed at the first sign-in).");
        } elseif ($adminEmail === null) {
            $this->line('Super Admin: none invited (use --admin-email to invite one).');
        }

        return self::SUCCESS;
    }

    private function stringArgument(string $key): string
    {
        $value = $this->argument($key);

        return is_string($value) ? $value : '';
    }

    private function stringOption(string $key): ?string
    {
        $value = $this->option($key);

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
