<?php

declare(strict_types=1);

namespace App\Auth;

use App\Central\Models\PlatformUser;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * A sign-in that passed the password and waits for the two-step code (D-207), kept in the session of the host
 * (sessions never cross hosts). It expires after TTL seconds; MAX_WRONG wrong codes cancel it.
 */
final class PendingSignIn
{
    public const int MAX_WRONG = 5;

    public const int TTL = 600;

    private const string KEY = 'auth.pending_sign_in';

    public static function start(Request $request, User|PlatformUser $user, bool $remember): void
    {
        $request->session()->put(self::KEY, [
            'id' => $user->id,
            'remember' => $remember,
            'at' => now()->getTimestamp(),
            'wrong' => 0,
        ]);
    }

    /**
     * @return array{id: int, remember: bool, at: int, wrong: int}|null
     */
    public static function get(Request $request): ?array
    {
        $pending = $request->session()->get(self::KEY);

        if (! is_array($pending) || ! is_int($pending['id'] ?? null) || ! is_int($pending['at'] ?? null)) {
            return null;
        }

        return [
            'id' => $pending['id'],
            'remember' => ($pending['remember'] ?? false) === true,
            'at' => $pending['at'],
            'wrong' => is_int($pending['wrong'] ?? null) ? $pending['wrong'] : 0,
        ];
    }

    /**
     * @param  array{id: int, remember: bool, at: int, wrong: int}  $pending
     */
    public static function expired(array $pending): bool
    {
        return now()->getTimestamp() - $pending['at'] > self::TTL;
    }

    /**
     * Counts a wrong code and returns how many there were in this sign-in.
     */
    public static function wrong(Request $request): int
    {
        $pending = self::get($request);

        if ($pending === null) {
            return self::MAX_WRONG;
        }

        $pending['wrong']++;
        $request->session()->put(self::KEY, $pending);

        return $pending['wrong'];
    }

    public static function clear(Request $request): void
    {
        $request->session()->forget(self::KEY);
    }
}
