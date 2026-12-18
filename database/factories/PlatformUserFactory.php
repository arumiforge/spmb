<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Central\Models\PlatformUser;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Override;

/**
 * Platform Admins (tests and demo data). Default password: `password`.
 *
 * @extends Factory<PlatformUser>
 */
class PlatformUserFactory extends Factory
{
    #[Override]
    protected $model = PlatformUser::class;

    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'username' => null,
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'password_change_required' => false,
        ];
    }

    /**
     * Two-step verification switched on and confirmed (same secret and codes as UserFactory::twoFactor()).
     */
    public function twoFactor(string $secret = 'JBSWY3DPEHPK3PXP'): static
    {
        return $this->state(fn (array $attributes): array => UserFactory::twoFactorColumns($secret));
    }

    public function deactivated(): static
    {
        return $this->state(fn (array $attributes): array => ['deactivated_at' => now()]);
    }

    public function mustChangePassword(): static
    {
        return $this->state(fn (array $attributes): array => ['password_change_required' => true]);
    }
}
