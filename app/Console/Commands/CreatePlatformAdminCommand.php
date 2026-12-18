<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Auth\TemporaryPassword;
use App\Auth\Username;
use App\Central\Models\PlatformUser;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Creates a Platform Admin (D-206) with a random temporary password, shown once here and never stored in clear or
 * sent anywhere. The admin must choose a new password and switch on two-step verification at first sign-in (D-207).
 * The new account is recorded in the central audit log with the console as actor.
 */
#[Signature('spmb:platform:admin {email : Email address} {name : Full name} {--username= : Optional sign-in name}')]
#[Description('Create a Platform Admin with a temporary password')]
final class CreatePlatformAdminCommand extends Command
{
    public function handle(): int
    {
        $input = [
            'email' => Str::lower(trim((string) $this->argument('email'))),
            'name' => trim((string) $this->argument('name')),
            'username' => is_string($this->option('username')) ? Str::lower(trim($this->option('username'))) : null,
        ];

        $validator = Validator::make($input, [
            'email' => ['required', 'email', 'max:255', 'unique:central.platform_users,email'],
            'name' => ['required', 'string', 'max:255'],
            'username' => ['nullable', ...Username::rules(), 'unique:central.platform_users,username'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $password = TemporaryPassword::generate();

        $admin = PlatformUser::query()->create([
            ...$input,
            'password' => $password,
            'password_change_required' => true,
        ]);

        $this->info("Platform Admin [{$admin->email}] created (id {$admin->id}).");
        $this->line("Temporary password (shown once): <comment>{$password}</comment>");
        $this->line('They must choose a new password and switch on two-step verification at first sign-in.');

        return self::SUCCESS;
    }
}
