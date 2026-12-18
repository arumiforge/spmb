<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Central\Models\PlatformUser;
use App\Central\Support\Models\SupportGrant;
use App\Central\Support\Models\SupportSession;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Override;

/**
 * Support sessions (tests). Default: started now under a new grant for the current school, by a new Platform Admin.
 *
 * @extends Factory<SupportSession>
 */
class SupportSessionFactory extends Factory
{
    #[Override]
    protected $model = SupportSession::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'support_grant_id' => SupportGrant::factory(),
            'school_id' => static fn (array $attributes): string => SupportGrant::query()->whereKey($attributes['support_grant_id'])->firstOrFail()->school_id,
            'platform_user_id' => PlatformUser::factory(),
            'started_at' => now(),
            'last_seen_at' => now(),
        ];
    }

    /**
     * Not started yet: waiting for its one-time hand-over token (`$token`, stored hashed).
     */
    public function pendingHandover(?string $token = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'handover_token_hash' => SupportSession::hashToken($token ?? Str::random(64)),
            'handover_expires_at' => now()->addMinute(),
            'started_at' => null,
            'last_seen_at' => null,
        ]);
    }
}
