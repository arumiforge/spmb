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
 * - before: an Inertia visit that sends JSON (the client's default without files) has its body copied
 *   into the POST values the way form data would arrive (true → "1", false → "0", null → ""), so
 *   controllers keep reading getPost() whichever way the page sent the form;
 * - before: an Inertia GET with an old asset version gets 409 + X-Inertia-Location, so the browser
 *   reloads the page and picks up the new build (flash messages are kept for that reload);
 * - after: a 302 after PUT/PATCH/DELETE becomes 303, so the browser follows it with GET; Inertia visits
 *   also count as the "previous URL" for redirect()->back(), which CI4 skips for AJAX/JSON responses.
 */
class Inertia implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! $request instanceof IncomingRequest || ! Factory::isInertiaRequest($request)) {
            return null;
        }

        if ($request->getMethod() !== 'GET') {
            self::jsonToPost($request);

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

    /**
     * Copies a JSON object body into the POST values (PHP fills $_POST only for form bodies).
     */
    public static function jsonToPost(IncomingRequest $request): void
    {
        if (! str_contains(strtolower($request->getHeaderLine('Content-Type')), 'application/json')) {
            return;
        }

        $data = json_decode((string) $request->getBody(), true);

        if (! is_array($data) || array_is_list($data) && $data !== []) {
            return;
        }

        $post = self::formValues($data);
        $request->setGlobal('post', [...(array) $request->fetchGlobal('post'), ...$post]);
        $request->setGlobal('request', [...(array) $request->fetchGlobal('request'), ...$post]);
    }

    /**
     * @param array<array-key, mixed> $values
     *
     * @return array<array-key, mixed>
     */
    private static function formValues(array $values): array
    {
        return array_map(static fn (mixed $value): mixed => match (true) {
            is_array($value)  => self::formValues($value),
            $value === true   => '1',
            $value === false  => '0',
            $value === null   => '',
            is_scalar($value) => (string) $value,
            default           => '',
        }, $values);
    }
}
