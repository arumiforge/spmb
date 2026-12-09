<?php

declare(strict_types=1);

namespace App\Libraries\Inertia;

use App\Libraries\Locales;
use Closure;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use JsonException;

/**
 * Server side of the Inertia protocol (v3 client, `@inertiajs/react`) for CodeIgniter 4 (D-132, plan 1.2).
 * Shared instance: `service('inertia')`; controllers use the `Inertia` facade.
 *
 * - First visit: HTML root view (app/Views/inertia.php) with the page object in a JSON script tag.
 * - Inertia visit (`X-Inertia: true`): the page object as JSON.
 * - Partial reload: only the props named in X-Inertia-Partial-Data (or all but X-Inertia-Partial-Except),
 *   plus `always` props; `optional` props are sent only when named.
 * - Asset version, 303 redirects and the previous URL: App\Filters\Inertia.
 */
class Factory
{
    public const ROOT_VIEW = 'inertia';

    /**
     * @var array<string, mixed>
     */
    private array $shared = [];

    private Closure|string|null $version = null;
    private ?Ssr $ssr                    = null;

    public function __construct(private readonly Vite $vite = new Vite())
    {
    }

    /**
     * The SSR client (D-142); tests swap it with setSsr().
     */
    public function ssr(): Ssr
    {
        return $this->ssr ??= new Ssr();
    }

    public function setSsr(?Ssr $ssr): void
    {
        $this->ssr = $ssr;
    }

    public function vite(): Vite
    {
        return $this->vite;
    }

    /**
     * Adds props to every page. `share(['key' => value])` or `share('key', value)`; values may be closures.
     *
     * @param array<string, mixed>|string $key
     */
    public function share(array|string $key, mixed $value = null): void
    {
        if (is_array($key)) {
            $this->shared = [...$this->shared, ...$key];
        } else {
            $this->shared[$key] = $value;
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function getShared(): array
    {
        return [...SharedProps::defaults(), ...$this->shared];
    }

    public function flushShared(): void
    {
        $this->shared = [];
    }

    /**
     * Overrides the asset version (tests); by default the Vite manifest hash.
     */
    public function setVersion(Closure|string|null $version): void
    {
        $this->version = $version;
    }

    public function version(): string
    {
        $version = $this->version instanceof Closure ? ($this->version)() : $this->version;

        return (string) ($version ?? $this->vite->version());
    }

    public static function isInertiaRequest(?RequestInterface $request = null): bool
    {
        $request ??= service('request');

        return $request->getHeaderLine('X-Inertia') === 'true';
    }

    /**
     * @param array<string, mixed> $props    Page props: values, closures, Inertia::optional(), Inertia::always()
     * @param list<string>         $lang     Language files whose lines the page reads with useT() (plan 1.4)
     * @param array<string, mixed> $viewData Extra data for the root view (e.g. a server-side title, `robots`)
     * @param bool                 $ssr      Render on the server through spmb-ssr (public pages only, D-142). Such pages
     *                                       are indexable by default (`robots` "index, follow"); others stay "noindex".
     */
    public function render(string $component, array $props = [], array $lang = [], array $viewData = [], bool $ssr = false): ResponseInterface
    {
        /** @var IncomingRequest $request */
        $request  = service('request');
        $response = service('response');
        $page     = $this->page($request, $component, $props, $lang);

        $response->setHeader('Vary', 'X-Inertia');
        self::setXsrfCookie($response);

        if (self::isInertiaRequest($request)) {
            return $response
                ->setHeader('X-Inertia', 'true')
                ->setContentType('application/json')
                ->setBody($this->encode($page));
        }

        // Only full page loads are rendered on the server; Inertia visits get JSON as above.
        $rendered = $ssr ? $this->ssr()->render($page) : null;

        return $response
            ->setContentType('text/html')
            ->setBody(view(self::ROOT_VIEW, [
                'robots' => $ssr ? 'index, follow' : 'noindex',
                ...$viewData,
                'ssr'      => $rendered,
                'page'     => $page,
                'pageJson' => $this->encode($page),
                'vite'     => $this->vite,
                'brand'    => SharedProps::brandColor(),
                'appName'  => (string) setting('School.name'),
                'locale'   => Locales::current(),
                'dir'      => Locales::direction(),
            ], ['saveData' => false]));
    }

    /**
     * The page object: {component, props, url, version, encryptHistory, clearHistory, flash}.
     *
     * @param array<string, mixed> $props
     * @param list<string>         $lang
     *
     * @return array<string, mixed>
     */
    public function page(IncomingRequest $request, string $component, array $props = [], array $lang = []): array
    {
        $all = [...$this->getShared(), ...$props];

        if ($lang !== []) {
            $all['t'] ??= static fn (): array => (new Translations())->load($lang);
        } else {
            $all['t'] ??= [];
        }

        $partial = self::isInertiaRequest($request)
            && $request->getHeaderLine('X-Inertia-Partial-Component') === $component;

        $all = $partial ? $this->partialProps($request, $all) : array_filter(
            $all,
            static fn (mixed $prop): bool => ! $prop instanceof OptionalProp,
        );

        return [
            'component'      => $component,
            'props'          => $this->resolve($all),
            'url'            => $this->url($request),
            'version'        => $this->version(),
            'encryptHistory' => false,
            'clearHistory'   => false,
            'flash'          => $this->flash(),
        ];
    }

    /**
     * @param array<string, mixed> $props
     *
     * @return array<string, mixed>
     */
    private function partialProps(IncomingRequest $request, array $props): array
    {
        $list = static fn (string $header): array => array_values(array_filter(array_map(
            'trim',
            explode(',', $request->getHeaderLine($header)),
        ), static fn (string $key): bool => $key !== ''));

        $only   = $list('X-Inertia-Partial-Data');
        $except = $list('X-Inertia-Partial-Except');
        $keep   = [];

        foreach ($props as $key => $prop) {
            $named = in_array($key, $only, true);
            // Optional props only when named; the rest when named, or when no list is given.
            $wanted = ($named || ($only === [] && ! $prop instanceof OptionalProp)) && ! in_array($key, $except, true);

            if ($wanted || $prop instanceof AlwaysProp) {
                $keep[$key] = $prop;
            }
        }

        return $keep;
    }

    /**
     * Evaluates closures and prop wrappers, also inside nested arrays.
     *
     * @param array<array-key, mixed> $props
     *
     * @return array<array-key, mixed>
     */
    private function resolve(array $props): array
    {
        foreach ($props as $key => $prop) {
            if ($prop instanceof OptionalProp || $prop instanceof AlwaysProp) {
                $prop = $prop->resolve();
            } elseif ($prop instanceof Closure) {
                $prop = $prop();
            }

            $props[$key] = is_array($prop) ? $this->resolve($prop) : $prop;
        }

        return $props;
    }

    /**
     * Path and query of the current request, as the browser should show it.
     */
    private function url(IncomingRequest $request): string
    {
        $uri   = $request->getUri();
        $path  = '/' . ltrim($uri->getPath(), '/');
        $query = $uri->getQuery();

        return $query === '' ? $path : $path . '?' . $query;
    }

    /**
     * One-time messages for the page (`->with('message', …)` etc.), without validation errors and CI4 internals.
     *
     * @return array<string, mixed>|object
     */
    private function flash(): array|object
    {
        $flash = [];

        foreach ((array) (service('session')->getFlashdata() ?? []) as $key => $value) {
            if ($key !== 'errors' && ! str_starts_with((string) $key, '_ci_')) {
                $flash[$key] = $value;
            }
        }

        // An empty object, not [], so the client always receives a map.
        return $flash === [] ? (object) [] : $flash;
    }

    /**
     * CSRF for the Inertia client (plan 1.2): CI4 keeps its session token; this readable cookie mirrors it
     * and the client sends it back as X-XSRF-TOKEN (Config\Security::$headerName). Public for JSON endpoints
     * that pages call with fetch: the token regenerates after every POST, so their answers must refresh it too.
     */
    public static function setXsrfCookie(ResponseInterface $response): void
    {
        $security = config('Security');

        $response->setCookie([
            'name'     => 'XSRF-TOKEN',
            'value'    => csrf_hash(),
            'expire'   => $security->expires,
            'prefix'   => '',
            'httponly' => false,
            'samesite' => 'Lax',
        ]);
    }

    /**
     * @param array<string, mixed> $page
     */
    private function encode(array $page): string
    {
        try {
            return json_encode(
                $page,
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT,
            );
        } catch (JsonException $e) {
            log_message('error', 'Inertia page could not be encoded: ' . $e->getMessage());

            throw $e;
        }
    }

    /**
     * External or non-Inertia location (file download, another site): 409 + X-Inertia-Location for
     * Inertia visits, so the client does a full page visit; a plain redirect otherwise.
     */
    public function location(string $url): ResponseInterface
    {
        if (self::isInertiaRequest()) {
            return service('response')
                ->setStatusCode(409)
                ->setHeader('X-Inertia-Location', $url)
                ->setBody('');
        }

        return redirect()->to($url);
    }
}
