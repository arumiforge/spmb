<?php

declare(strict_types=1);

namespace App\Central\Schools\Provisioning\Steps;

use App\Auth\Roles\SchoolRole;
use App\Central\Models\Domain;
use App\Central\Models\School;
use App\Central\Schools\Provisioning\Models\ProvisioningRun;
use App\Central\Schools\Provisioning\ProvisioningStep;
use App\Central\Schools\Provisioning\SuperAdminInvitation;
use App\Models\User;
use App\Modules\Pengguna\Actions\UserAccounts;
use App\Modules\Pengguna\Support\InterviewAccess;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Mail;

/**
 * The school's first Super Admin (D-207, D-219), made with the Pengguna action inside the school: a temporary
 * password that must be changed at the first sign-in. The password is kept encrypted on the run until the Platform
 * Admin who started it reveals it once (it is never written to the log or the email). The invitation email carries
 * the sign-in link on the school's primary domain, without the password.
 *
 * Idempotent: an account with the email is kept; if its password was lost before it was stored on the run, a new
 * temporary one is made. The email is sent once (`invited_at`).
 */
final readonly class SuperAdminStep implements ProvisioningStep
{
    public function __construct(private UserAccounts $accounts) {}

    public function key(): string
    {
        return 'super_admin';
    }

    public function label(): string
    {
        return 'Super Admin';
    }

    public function run(School $school, ProvisioningRun $run): string
    {
        $email = $run->option('admin_email');

        if ($email === null) {
            return 'No Super Admin given; skipped.';
        }

        $name = $run->option('admin_name') ?? $email;
        $needsPassword = $run->temporary_password === null && $run->password_revealed_at === null;

        /** @var array{0: bool, 1: string|null} $result */
        $result = $school->execute(function () use ($email, $name, $needsPassword): array {
            $user = User::query()->where('email', $email)->first();

            if (! $user instanceof User) {
                [, $password] = $this->accounts->create(
                    ['name' => $name, 'username' => null, 'email' => $email],
                    [SchoolRole::SuperAdmin],
                    InterviewAccess::None,
                );

                return [true, $password];
            }

            return [false, $needsPassword ? $this->accounts->resetPassword($user) : null];
        });

        [$created, $password] = $result;

        if ($password !== null) {
            $run->forceFill(['temporary_password' => $password])->save();
        }

        $line = $created ? "Super Admin account created for {$email}." : "Super Admin account for {$email} already exists.";

        if ($run->invited_at !== null) {
            return $line.' Invitation already sent.';
        }

        $host = $school->domains()->where('is_primary', true)->value('host');

        if (! is_string($host)) {
            return $line.' No primary domain: no invitation sent.';
        }

        Mail::to($email, $name)->send(new SuperAdminInvitation($school->name, $name, self::signInUrl($host)));
        $run->forceFill(['invited_at' => CarbonImmutable::now()])->save();

        return $line.' Invitation sent.';
    }

    /**
     * The sign-in page on the school's host, with the scheme of APP_URL (https unless the app runs on http).
     */
    public static function signInUrl(string $host): string
    {
        $scheme = parse_url(config()->string('app.url', ''), PHP_URL_SCHEME);

        return (is_string($scheme) && $scheme !== '' ? $scheme : 'https').'://'.Domain::normalizeHost($host).'/masuk';
    }
}
