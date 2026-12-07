<?php

declare(strict_types=1);

use App\Libraries\Inertia\Inertia;
use App\Libraries\Inertia\Ssr;
use CodeIgniter\HTTP\Exceptions\HTTPException;
use CodeIgniter\HTTP\Response;
use CodeIgniter\HTTP\URI;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Test\Mock\MockCURLRequest;
use Config\App;
use Config\Inertia as InertiaConfig;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;

/**
 * A fake spmb-ssr service: records each call and answers with a fixed output, or fails like a timeout.
 */
final class FakeSsrClient extends MockCURLRequest
{
    /**
     * @var list<array<int, mixed>>
     */
    public array $calls = [];

    public bool $timeout = false;

    public function __construct()
    {
        parent::__construct(new App(), new URI('http://spmb-ssr:13714/'), new Response(new App()));
    }

    protected function sendRequest(array $curlOptions = []): string
    {
        $this->calls[] = $curlOptions;

        if ($this->timeout) {
            throw HTTPException::forCurlError('28', 'Operation timed out after 1500 milliseconds');
        }

        return parent::sendRequest($curlOptions);
    }
}

/**
 * Server-side rendering of public pages (D-142): pages that ask for it get the HTML from spmb-ssr; any failure
 * falls back to the client render with status 200; nothing is called while SSR is off or for other pages.
 *
 * @internal
 */
final class InertiaSsrTest extends CIUnitTestCase
{
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;

    protected $namespace;
    protected $refresh = true;
    private FakeSsrClient $client;

    protected function setUp(): void
    {
        parent::setUp();
        service('inertia')->setVersion('v1');
        $this->client = new FakeSsrClient();
        $this->useSsr(true);
        $this->routes = null;
        $this->withRoutes([
            ['get', 'ssr-test/publik', static fn () => Inertia::render('Test/Publik', ['judul' => 'Halo'], ssr: true)],
            ['get', 'ssr-test/staf', static fn () => Inertia::render('Test/Staf', ['judul' => 'Halo'])],
        ]);
    }

    protected function tearDown(): void
    {
        service('inertia')->setSsr(null);
        service('inertia')->setVersion(null);
        parent::tearDown();
    }

    private function useSsr(bool $enabled): void
    {
        $config      = new InertiaConfig();
        $config->ssr = ['enabled' => $enabled, 'url' => 'http://spmb-ssr:13714/render', 'timeout' => 1.5];
        service('inertia')->setSsr(new Ssr($config, $this->client));
    }

    private function answer(int $status, string $json): void
    {
        $this->client->setOutput("HTTP/1.1 {$status} OK\r\nContent-Type: application/json\r\n\r\n" . $json);
    }

    public function testRenderedHeadAndBodyAreEmbedded(): void
    {
        $this->answer(200, json_encode([
            'head' => ['<title inertia>Halo · Sekolah</title>', '<meta name="description" content="Uji">'],
            'body' => '<script data-page="app" type="application/json">{}</script><div data-server-rendered="true" id="app"><h1>Halo dari server</h1></div>',
        ], JSON_THROW_ON_ERROR));

        $result = $this->get('ssr-test/publik');
        $result->assertStatus(200);
        $body = (string) $result->response()->getBody();

        $this->assertStringContainsString('<h1>Halo dari server</h1>', $body);
        $this->assertStringContainsString('data-server-rendered="true"', $body);
        $this->assertStringContainsString('<title inertia>Halo · Sekolah</title>', $body);
        $this->assertStringContainsString('<meta name="description" content="Uji">', $body);
        // The server title replaces the root view's own <title>; public pages are indexable.
        $this->assertSame(1, substr_count($body, '<title'));
        $this->assertStringContainsString('<meta name="robots" content="index, follow">', $body);
        $this->assertStringNotContainsString('<div id="app"></div>', $body);

        $this->assertCount(1, $this->client->calls);
        $call = $this->client->calls[0];
        $this->assertSame('http://spmb-ssr:13714/render', $call[CURLOPT_URL]);
        $this->assertSame(1500.0, (float) $call[CURLOPT_TIMEOUT_MS]);
        $sent = json_decode((string) $call[CURLOPT_POSTFIELDS], true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('Test/Publik', $sent['component']);
        $this->assertSame('Halo', $sent['props']['judul']);
    }

    public function testTimeoutFallsBackToTheClientRender(): void
    {
        $this->client->timeout = true;

        $result = $this->get('ssr-test/publik');

        $this->assertInertia($result, 'Test/Publik');
        $body = (string) $result->response()->getBody();
        $this->assertStringContainsString('<div id="app"></div>', $body);
        $this->assertStringNotContainsString('data-server-rendered', $body);
        $this->assertCount(1, $this->client->calls);
    }

    public function testErrorStatusFallsBackToTheClientRender(): void
    {
        $this->answer(500, '{"error":"window is not defined"}');

        $result = $this->get('ssr-test/publik');

        $this->assertInertia($result, 'Test/Publik');
        $this->assertStringContainsString('<div id="app"></div>', (string) $result->response()->getBody());
    }

    public function testInvalidAnswerFallsBackToTheClientRender(): void
    {
        $this->answer(200, 'bukan json');
        $this->assertInertia($this->get('ssr-test/publik'), 'Test/Publik');

        $this->answer(200, '{"head":[],"body":"<p>tanpa akar</p>"}');
        $result = $this->get('ssr-test/publik');
        $this->assertInertia($result, 'Test/Publik');
        $this->assertStringNotContainsString('tanpa akar', (string) $result->response()->getBody());
    }

    public function testDisabledSsrMakesNoCall(): void
    {
        $this->useSsr(false);

        $result = $this->get('ssr-test/publik');

        $this->assertInertia($result, 'Test/Publik');
        $this->assertSame([], $this->client->calls);
        // Still a public page: indexable, with the client-side markup.
        $this->assertStringContainsString('<meta name="robots" content="index, follow">', (string) $result->response()->getBody());
    }

    public function testOnlyPagesThatAskGetSsr(): void
    {
        $result = $this->get('ssr-test/staf');

        $this->assertInertia($result, 'Test/Staf');
        $this->assertSame([], $this->client->calls);
        $this->assertStringContainsString('<meta name="robots" content="noindex">', (string) $result->response()->getBody());
    }

    public function testInertiaVisitsGetJsonWithoutSsr(): void
    {
        $result = $this->withHeaders($this->inertiaHeaders())->get('ssr-test/publik');

        $this->assertInertia($result, 'Test/Publik');
        $this->assertSame([], $this->client->calls);
    }

    public function testSsrIsOffByDefault(): void
    {
        $this->assertFalse((new Ssr(new InertiaConfig()))->enabled());
        $this->assertNull((new Ssr(new InertiaConfig()))->render(['component' => 'Test/Publik']));
    }
}
