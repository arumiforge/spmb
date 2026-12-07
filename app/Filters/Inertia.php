<?php

declare(strict_types=1);

namespace App\Filters;

use App\Libraries\Inertia\Factory;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Inertia protocol around every request (global filter, plan 1.2):
 * - before: an Inertia GET with an old asset version gets 409 + X-Inertia-Location, so the browser
 *   reloads the page and picks up the new build (flash messages are kept for that reload);
 * - after: a 302 after PUT/PATCH/DELETE becomes 303, so the browser follows it with GET; Inertia visits
 *   also count as the "previous URL" for redirect()->back(), which CI4 skips for AJAX/JSON responses.
 */
class Inertia implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! $request instanceof IncomingRequest || ! Factory::isInertiaRequest($request) || $request->getMethod() !== 'GET') {
            return null;
        }

        $version = service('inertia')->version();

        if ($request->getHeaderLine('X-Inertia-Version') === $version) {
            return null;
        }

        $session = service('session');
        $session->keepFlashdata(array_keys((array) ($session->getFlashdata() ?? [])));

        return service('response')
            ->setStatusCode(409)
            ->setHeader('X-Inertia-Location', (string) current_url(true))
            ->setBody('');
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        if (! $request instanceof IncomingRequest || ! Factory::isInertiaRequest($request)) {
            return null;
        }

        if ($response->getStatusCode() === 302 && in_array($request->getMethod(), ['PUT', 'PATCH', 'DELETE'], true)) {
            $response->setStatusCode(303);
        }

        if ($request->getMethod() === 'GET' && $response->getStatusCode() === 200 && ! $response instanceof RedirectResponse
            && $response->getHeaderLine('X-Inertia') === 'true') {
            service('session')->set('_ci_previous_url', (string) current_url(true));
        }

        return $response;
    }
}
