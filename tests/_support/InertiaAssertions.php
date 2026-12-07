<?php

declare(strict_types=1);

namespace Tests\Support;

use CodeIgniter\Test\TestResponse;
use PHPUnit\Framework\Assert;

/**
 * Feature-test helpers for Inertia pages (plan 1.6). Works for both answers: the HTML first visit (page
 * object in the root view's JSON script tag) and an Inertia visit (JSON body).
 *
 *   $this->assertInertia($result, 'App/Dashboard', function (array $props) {
 *       $this->assertSame('Dasbor', $props['t']['App']['dashboard']);
 *   });
 */
trait InertiaAssertions
{
    /**
     * Headers of an Inertia visit, optionally with the current asset version.
     *
     * @param array<string, string> $extra
     *
     * @return array<string, string>
     */
    protected function inertiaHeaders(array $extra = []): array
    {
        return ['X-Inertia' => 'true', 'X-Inertia-Version' => service('inertia')->version(), 'X-Requested-With' => 'XMLHttpRequest', ...$extra];
    }

    /**
     * The page object of a response.
     *
     * @return array<string, mixed>
     */
    protected function inertiaPage(TestResponse $result): array
    {
        $body = (string) $result->response()->getBody();

        if ($result->response()->getHeaderLine('X-Inertia') === 'true') {
            return json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        }

        Assert::assertSame(
            1,
            preg_match('#<script data-page="app" type="application/json">(.*?)</script>#s', $body, $match),
            'No Inertia page object in the HTML response.',
        );

        return json_decode($match[1], true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * Asserts the response is the given Inertia page and passes its props (and the whole page) to $check.
     *
     * @param (callable(array<string, mixed>, array<string, mixed>): void)|null $check
     *
     * @return array<string, mixed> The page object
     */
    protected function assertInertia(TestResponse $result, string $component, ?callable $check = null): array
    {
        $result->assertStatus(200);
        Assert::assertStringContainsString('X-Inertia', $result->response()->getHeaderLine('Vary'));

        $page = $this->inertiaPage($result);

        Assert::assertSame($component, $page['component'] ?? null, 'Inertia component');

        foreach (['props', 'url', 'version'] as $key) {
            Assert::assertArrayHasKey($key, $page, "Inertia page without {$key}");
        }

        if ($check !== null) {
            $check($page['props'], $page);
        }

        return $page;
    }
}
