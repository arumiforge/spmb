<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\RecoveryCode;

/**
 * Staff accounts of the current school (tests and demo data). Default password: `password`.
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'username' => null,
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'password_change_required' => false,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes): array => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Two-step verification switched on and confirmed (TOTP secret `JBSWY3DPEHPK3PXP`, recovery codes `code-1` … `code-8`).
     */
    public function twoFactor(string $secret = 'JBSWY3DPEHPK3PXP'): static
    {
        return $this->state(fn (array $attributes): array => self::twoFactorColumns($secret));
    }

    public function deactivated(): static
    {
        return $this->state(fn (array $attributes): array => ['deactivated_at' => now()]);
    }

    public function mustChangePassword(): static
    {
        return $this->state(fn (array $attributes): array => ['password_change_required' => true]);
    }

    /**
     * The hidden support user of Platform Admin `$platformUserId` (D-209): random unusable password.
     */
    public function support(int $platformUserId = 1): static
    {
        return $this->state(fn (array $attributes): array => [
            'support_platform_user_id' => $platformUserId,
            'email' => 'support-'.$platformUserId.'@support.invalid',
            'password' => Str::random(64),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function twoFactorColumns(string $secret): array
    {
        $codes = array_map(static fn (int $index): string => 'code-'.$index, range(1, 8));

        return [
            'two_factor_secret' => Fortify::currentEncrypter()->encrypt($secret),
            'two_factor_recovery_codes' => Fortify::currentEncrypter()->encrypt((string) json_encode($codes)),
            'two_factor_confirmed_at' => now(),
        ];
    }

    /**
     * Random recovery codes in Fortify's format (for code that needs real ones).
     *
     * @return list<string>
     */
    public static function recoveryCodes(): array
    {
        return array_map(RecoveryCode::generate(...), range(1, 8));
    }
}
