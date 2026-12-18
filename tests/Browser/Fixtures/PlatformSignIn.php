<?php

declare(strict_types=1);

namespace Tests\Browser\Fixtures;

use App\Auth\AuthContext;
use App\Central\Models\PlatformUser;
use App\Console\Commands\Testing\BrowserFixture;
use Illuminate\Auth\SessionGuard;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * TESTING ONLY: a new Platform Admin (two-step verification on, D-207) signed in on the central host without the
 * sign-in page. Writes a session in the central session store and returns its encrypted cookie, which the spec adds
 * to the browser for `localhost`. Run without `--school`.
 */
final class PlatformSignIn implements BrowserFixture
{
    public function __invoke(array $data): array
    {
        $admin = PlatformUser::factory()->twoFactor()->create(['name' => 'Platform '.Str::random(6)]);

        $guard = Auth::guard(AuthContext::PLATFORM_GUARD);
        throw_unless($guard instanceof SessionGuard, RuntimeException::class, 'The platform guard is not a session guard.');

        $session = $guard->getSession();
        $session->start();
        $session->put($guard->getName(), $admin->getAuthIdentifier());
        $session->save();

        $name = (string) config('session.cookie');
        $key = Crypt::getKey();
        $value = Crypt::encrypt(CookieValuePrefix::create($name, $key).$session->getId(), false);

        return [
            'name' => $admin->name,
            'cookie' => ['name' => $name, 'value' => $value],
        ];
    }
}
