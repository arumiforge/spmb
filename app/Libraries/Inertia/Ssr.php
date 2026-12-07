<?php

declare(strict_types=1);

namespace App\Libraries\Inertia;

use CodeIgniter\HTTP\CURLRequest;
use Config\Inertia as InertiaConfig;
use Config\Services;
use JsonException;
use Throwable;

/**
 * Server-side rendering of a page through the `spmb-ssr` Node service (resources/js/ssr.tsx, D-142).
 *
 * POSTs the page object to Config\Inertia::$ssr['url'] and returns the rendered head tags and body
 * (`<script data-page …>` + `<div data-server-rendered="true" id="app">…</div>`). Any failure (service off,
 * timeout, error status, bad answer) returns null and is logged, so the page falls back to rendering in the
 * browser: SSR can make a page faster and visible to search engines, never break it.
 */
class Ssr
{
    private readonly InertiaConfig $config;

    /**
     * @param CURLRequest|null $client HTTP client; tests pass a mock (CodeIgniter\Test\Mock\MockCURLRequest)
     */
    public function __construct(?InertiaConfig $config = null, private ?CURLRequest $client = null)
    {
        $this->config = $config ?? config(InertiaConfig::class);
    }

    public function enabled(): bool
    {
        return (bool) ($this->config->ssr['enabled'] ?? false) && $this->url() !== '';
    }

    public function url(): string
    {
        return trim((string) ($this->config->ssr['url'] ?? ''));
    }

    /**
     * Seconds the PHP side waits for the service, the connection included (1.5 s by default).
     */
    public function timeout(): float
    {
        $timeout = (float) ($this->config->ssr['timeout'] ?? 1.5);

        return $timeout > 0 ? $timeout : 1.5;
    }

    /**
     * @param array<string, mixed> $page The Inertia page object
     *
     * @return array{head: string, body: string}|null Null when SSR is off or failed
     */
    public function render(array $page): ?array
    {
        if (! $this->enabled()) {
            return null;
        }

        $component = (string) ($page['component'] ?? '?');

        try {
            $response = $this->client()->post($this->url(), [
                'body'            => json_encode($page, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'headers'         => ['Content-Type' => 'application/json', 'Accept' => 'application/json'],
                'timeout'         => $this->timeout(),
                'connect_timeout' => $this->timeout(),
                'http_errors'     => false,
                // spmb-ssr is on the internal network: never through an HTTP(S)_PROXY from the environment.
                'proxy' => '',
            ]);

            $status = $response->getStatusCode();

            if ($status !== 200) {
                log_message('error', 'SSR of {component} failed with status {status}; the page renders in the browser.', ['component' => $component, 'status' => $status]);

                return null;
            }

            $data = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            log_message('error', 'SSR of {component} returned no valid JSON ({message}); the page renders in the browser.', ['component' => $component, 'message' => $e->getMessage()]);

            return null;
        } catch (Throwable $e) {
            log_message('error', 'SSR of {component} is not reachable ({message}); the page renders in the browser.', ['component' => $component, 'message' => $e->getMessage()]);

            return null;
        }

        $body = is_array($data) ? ($data['body'] ?? null) : null;

        if (! is_string($body) || ! str_contains($body, 'data-server-rendered')) {
            log_message('error', 'SSR of {component} returned no page body; the page renders in the browser.', ['component' => $component]);

            return null;
        }

        $head = $data['head'] ?? [];

        return [
            'head' => is_array($head) ? implode("\n", array_filter($head, is_string(...))) : (is_string($head) ? $head : ''),
            'body' => $body,
        ];
    }

    private function client(): CURLRequest
    {
        // A fresh client per call (not the shared instance), so no options or headers leak between requests.
        return $this->client ?? Services::curlrequest([], null, null, false);
    }
}
