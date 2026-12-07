<?php

declare(strict_types=1);

use App\Models\UserModel;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;

/**
 * @internal
 */
final class AuthFlowTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;

    protected $namespace;
    protected $refresh = true;

    private function user(?string $group): User
    {
        $users = model(UserModel::class, false);
        $users->save(new User(['username' => 'ani', 'email' => 'ani@example.test', 'password' => 'Rahasia-Kuat-2027', 'full_name' => 'Ani Wijaya']));
        $user = $users->findById($users->getInsertID());

        if ($group !== null) {
            $user->addGroup($group);
        }

        return $user;
    }

    public function testLoginPageUsesIndonesianSlug(): void
    {
        $result = $this->get('masuk');

        $this->assertInertia($result, 'App/Auth/Login', function (array $props): void {
            $this->assertSame(site_url('masuk'), $props['action']);
            $this->assertIsBool($props['allowRemember']);
            $this->assertSame(['login' => '', 'remember' => false], $props['old']);
            $this->assertSame(lang('Akun.loginTitle'), $props['t']['Akun']['loginTitle']);
            $this->assertNull($props['auth']['user']);
        });
    }

    public function testSignedInStaffAreSentOnFromTheLoginPage(): void
    {
        $result = $this->actingAs($this->user('panitia'))->get('masuk');

        $result->assertRedirect();
        $this->assertStringEndsWith('/admin', $result->getRedirectUrl());
    }

    public function testReactSignInLeavesInertiaForTheDashboard(): void
    {
        $this->user('panitia');
        auth()->logout();

        $result = $this->withHeaders($this->inertiaHeaders())->post('masuk', ['login' => 'ani', 'password' => 'Rahasia-Kuat-2027', 'remember' => '0']);

        // The dashboard is still a PHP page: a full page visit, not an Inertia redirect.
        $result->assertStatus(409);
        $this->assertStringEndsWith('/admin', $result->response()->getHeaderLine('X-Inertia-Location'));
        $this->assertSame('', $result->response()->getHeaderLine('Location'));
        $this->assertTrue(auth()->loggedIn());
    }

    public function testReactSignInErrorComesBackToTheLoginPage(): void
    {
        $this->user('panitia');
        auth()->logout();

        $result = $this->withHeaders($this->inertiaHeaders())->post('masuk', ['login' => 'ani', 'password' => 'salah-sekali-2027']);

        $result->assertRedirectTo(site_url('masuk'));
        $this->assertFalse(auth()->loggedIn());

        $page = $this->withSession()->withHeaders($this->inertiaHeaders())->get('masuk');
        $this->assertInertia($page, 'App/Auth/Login', function (array $props, array $page): void {
            $this->assertSame(lang('Auth.badAttempt'), $page['flash']['error']);
            $this->assertSame('ani', $props['old']['login']);
        });
    }

    public function testReactSignInValidationErrorsArePerField(): void
    {
        auth()->logout();
        $_SESSION['_ci_previous_url'] = site_url('masuk');

        $this->withHeaders($this->inertiaHeaders())->post('masuk', ['login' => '', 'password' => 'Rahasia-Kuat-2027']);

        $page = $this->withSession()->withHeaders($this->inertiaHeaders())->get('masuk');
        $this->assertInertia($page, 'App/Auth/Login', function (array $props): void {
            $this->assertSame(lang('Akun.loginFieldRequired'), $props['errors']['login']);
        });
    }

    public function testEnglishAndRegistrationRoutesAreNotExposed(): void
    {
        foreach (['login', 'register', 'logout', 'login/magic-link'] as $path) {
            $this->get($path)->assertStatus(404);
        }
    }

    public function testAdminRequiresLogin(): void
    {
        $result = $this->get('admin');

        $result->assertRedirect();
        $this->assertStringEndsWith('/masuk', $result->getRedirectUrl());
    }

    public function testStaffWithRoleSeesDashboard(): void
    {
        $result = $this->actingAs($this->user('panitia'))->get('admin');

        $result->assertOK();
        $result->assertSee('Ani Wijaya');
        $result->assertSee('Panitia');
    }

    public function testUserWithoutPermissionIsTurnedAway(): void
    {
        $result = $this->actingAs($this->user(null))->get('admin');

        $result->assertRedirect();
    }

    public function testStaffSignInWithUsername(): void
    {
        $this->user('panitia');

        $result = $this->post('masuk', ['login' => 'ani', 'password' => 'Rahasia-Kuat-2027']);

        $result->assertRedirect();
        $this->assertTrue(auth()->loggedIn());
        $this->assertSame('ani', auth()->user()->username);
    }

    public function testStaffSignInWithEmail(): void
    {
        $this->user('panitia');

        $result = $this->post('masuk', ['login' => 'ani@example.test', 'password' => 'Rahasia-Kuat-2027']);

        $result->assertRedirect();
        $this->assertTrue(auth()->loggedIn());
    }

    public function testWrongPasswordIsRefusedForUsername(): void
    {
        $this->user('panitia');
        auth()->logout();

        $result = $this->post('masuk', ['login' => 'ani', 'password' => 'salah-sekali-2027']);

        $result->assertRedirect();
        $this->assertFalse(auth()->loggedIn());
    }

    public function testEmptyLoginFieldShowsFriendlyMessage(): void
    {
        auth()->logout();

        $result = $this->post('masuk', ['login' => '', 'password' => 'Rahasia-Kuat-2027']);

        $result->assertRedirect();
        $this->assertFalse(auth()->loggedIn());
        $this->assertContains(lang('Akun.loginFieldRequired'), (array) session('errors'));
    }
}
