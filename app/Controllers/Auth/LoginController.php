<?php

declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Libraries\BrandingAssets;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Shield\Authentication\Authenticators\Session;
use CodeIgniter\Shield\Controllers\LoginController as ShieldLoginController;
use CodeIgniter\Shield\Validation\ValidationRules;

/**
 * Staff sign-in with one field for the email address or the username (D-080), shown in React
 * (`App/Auth/Login`, D-142).
 *
 * The form posts `login`; a value containing "@" is tried as the email, anything
 * else as the username. Everything else (throttling, remember me, 2FA action)
 * stays Shield's.
 */
class LoginController extends ShieldLoginController
{
    /**
     * Pages of the sign-in flow that are React pages; any other destination is still a PHP page.
     */
    private const INERTIA_ROUTES = ['login', 'auth-action-show'];

    public function loginView(): ResponseInterface
    {
        if (auth()->loggedIn()) {
            return self::fullVisit(redirect()->to(config('Auth')->loginRedirect())->withCookies());
        }

        /** @var Session $authenticator */
        $authenticator = auth('session')->getAuthenticator();

        if ($authenticator->hasAction()) {
            return redirect()->route('auth-action-show');
        }

        return Inertia::render('App/Auth/Login', [
            'action'        => url_to('login'),
            'logoWide'      => BrandingAssets::url('logoWide'),
            'allowRemember' => (bool) (setting('Auth.sessionConfig')['allowRemembering'] ?? false),
            'old'           => [
                'login'    => (string) (old('login') ?? old('email') ?? old('username') ?? ''),
                'remember' => (bool) old('remember'),
            ],
        ], lang: ['Akun']);
    }

    public function loginAction(): RedirectResponse
    {
        $post = (array) $this->request->getPost();
        // `login` is the form field; `email`/`username` are still accepted from older forms and clients.
        $login         = trim((string) ($post['login'] ?? $post['email'] ?? $post['username'] ?? ''));
        $post['login'] = $login;

        unset($post['email'], $post['username']);

        if ($login !== '') {
            $post[str_contains($login, '@') ? 'email' : 'username'] = $login;
        }

        $this->request->setGlobal('post', $post);

        return self::fullVisit(parent::loginAction());
    }

    /**
     * For an Inertia visit, a redirect to a page that is not React yet (the dashboard after signing in)
     * becomes a full page visit (409 + X-Inertia-Location), so the client does not show the PHP page in a
     * pop-up. The same response object is kept, so Shield's cookies (remember me) stay on it. Redirects
     * back to the sign-in pages stay normal Inertia redirects.
     */
    public static function fullVisit(RedirectResponse $response): RedirectResponse
    {
        $target = $response->getHeaderLine('Location');

        if (! Inertia::isInertiaRequest() || $target === '') {
            return $response;
        }

        foreach (self::INERTIA_ROUTES as $route) {
            if (rtrim($target, '/') === rtrim(url_to($route), '/')) {
                return $response;
            }
        }

        $response->removeHeader('Location');

        return $response->setStatusCode(409)->setHeader('X-Inertia-Location', $target);
    }

    /**
     * @return array<string, array<string, list<string>|string>|string>
     */
    protected function getValidationRules(): array
    {
        return [
            'login' => [
                'label'  => 'Akun.loginField',
                'rules'  => ['required', 'max_length[254]'],
                'errors' => ['required' => 'Akun.loginFieldRequired'],
            ],
            'password' => (new ValidationRules())->getPasswordRules(),
        ];
    }
}
