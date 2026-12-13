<?php

declare(strict_types=1);

use App\Controllers\Errors;
use App\Models\UserModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Exceptions;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;

/**
 * Friendly 403, 404 and 500 pages: the React page `App/Error` for full loads and Inertia visits, and the
 * self-contained fallback.
 *
 * @internal
 */
final class ErrorPagesTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;

    protected $namespace;
    protected $refresh = true;

    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
        $this->resetServices();
    }

    protected function tearDown(): void
    {
        setting()->forget('School.whatsapp');
        parent::tearDown();
    }

    private function makeStaff(): User
    {
        $users = model(UserModel::class, false);
        $users->save(new User(['username' => 'panitia1', 'email' => 'panitia1@example.test', 'password' => 'Rahasia-Kuat-2027']));
        $user = $users->findById($users->getInsertID());
        $user->addGroup('panitia');

        return $user;
    }

    /**
     * The Inertia page object inside a full HTML page.
     *
     * @return array<string, mixed>
     */
    private function pageIn(string $html): array
    {
        $this->assertSame(1, preg_match('#<script data-page="app" type="application/json">(.*?)</script>#s', $html, $m), 'no Inertia page object');

        return json_decode($m[1], true, 512, JSON_THROW_ON_ERROR);
    }

    public function testVisitorSeesTheReactNotFoundPageWithWhatsApp(): void
    {
        setting('School.whatsapp', '0812 3456 7890');

        $result = $this->get('halaman-yang-tidak-ada');

        $result->assertStatus(404);
        $result->assertSee(lang('App.notFoundTitle')); // <title>
        $result->assertDontSee('PageNotFoundException');
        $page = $this->pageIn($result->getBody());
        $this->assertSame('App/Error', $page['component']);
        $this->assertSame(404, $page['props']['status']);
        $this->assertSame('6281234567890', $page['props']['whatsapp']);
    }

    public function testSignedInStaffGetTheSamePageWithoutWhatsApp(): void
    {
        setting('School.whatsapp', '0812 3456 7890');

        $result = $this->actingAs($this->makeStaff())->get('admin/halaman-yang-tidak-ada');

        $result->assertStatus(404);
        $page = $this->pageIn($result->getBody());
        $this->assertSame('App/Error', $page['component']);
        $this->assertSame('', $page['props']['whatsapp']);
        $result->assertDontSee('nav-bawah');
    }

    public function testNotFoundThrownByAControllerUsesTheSamePage(): void
    {
        $users = model(UserModel::class, false);
        $users->save(new User(['username' => 'admin1', 'email' => 'admin1@example.test', 'password' => 'Rahasia-Kuat-2027']));
        $admin = $users->findById($users->getInsertID());
        $admin->addGroup('admin');

        $result = $this->actingAs($admin)->get('admin/pengguna/999999/ubah');

        $result->assertStatus(404);
        $this->assertSame(404, $this->pageIn($result->getBody())['props']['status']);
    }

    public function testServerErrorPageIsFriendlyAndHidesDetails(): void
    {
        service('routes')->loadRoutes(); // a real request has its routes loaded

        ob_start();
        include APPPATH . 'Views/errors/html/production.php';
        $html = (string) ob_get_clean();

        $this->assertStringContainsString(lang('App.serverErrorTitle'), $html);
        $this->assertSame(500, $this->pageIn($html)['props']['status']); // the React page, not the fallback
        $this->assertStringNotContainsString('Exception', $html);
    }

    public function testFallbackPageNeedsNothingButPhp(): void
    {
        $html = Errors::fallback(500);

        $this->assertStringContainsString('Maaf, ada gangguan di sistem', $html);
        $this->assertStringContainsString('lang="id"', $html);
        $this->assertStringContainsString('Halaman tidak ditemukan', Errors::fallback(404));
    }

    public function testInertiaVisitToAMissingPageGetsTheReactErrorPage(): void
    {
        $result = $this->actingAs($this->makeStaff())->withHeaders($this->inertiaHeaders())->get('admin/halaman-yang-tidak-ada');

        $this->assertReactError($result->response(), 404);
    }

    public function testInertiaVisitToAMissingRecordGetsTheReactErrorPage(): void
    {
        $users = model(UserModel::class, false);
        $users->save(new User(['username' => 'admin1', 'email' => 'admin1@example.test', 'password' => 'Rahasia-Kuat-2027']));
        $admin = $users->findById($users->getInsertID());
        $admin->addGroup('admin');

        $result = $this->actingAs($admin)->withHeaders($this->inertiaHeaders())->get('admin/pengguna/999999/ubah');

        $this->assertReactError($result->response(), 404);
    }

    public function testDeniedPageForInertiaVisits(): void
    {
        $this->assertReactError($this->actingAs($this->makeStaff())->withHeaders($this->inertiaHeaders())->get('admin/akses-ditolak')->response(), 403);
    }

    public function testDeniedPageForFullVisitsIsTheReactPage(): void
    {
        $html = $this->actingAs($this->makeStaff())->get('admin/akses-ditolak');
        $html->assertStatus(403);
        $html->assertSee(lang('App.deniedTitle'));
        $this->assertSame('', $html->response()->getHeaderLine('X-Inertia'));
        $this->assertSame('App/Error', $this->pageIn($html->getBody())['component']);
    }

    public function testServerErrorOnInertiaVisitGetsTheReactErrorPage(): void
    {
        $this->assertReactError($this->handleException(new RuntimeException('Rusak'), 500), 500);
        $this->assertReactError($this->handleException(PageNotFoundException::forPageNotFound(), 404), 404);
    }

    public function testServerErrorKeepsTheDebugPageWhenDetailsAreShown(): void
    {
        $this->assertTrue(Exceptions::displayErrors(), 'testing runs with display_errors on');

        $response = $this->handleException(new RuntimeException('Rusak'), 500, displayErrors: true);

        $this->assertSame('', $response->getHeaderLine('X-Inertia'));
    }

    /**
     * Runs the configured exception handler for an Inertia visit and returns the response it sent.
     */
    private function handleException(Throwable $exception, int $status, bool $displayErrors = false): ResponseInterface
    {
        $request = service('request');
        $request->setHeader('X-Inertia', 'true');
        $request->setHeader('Accept', 'text/html, application/xhtml+xml');
        $response = service('response');
        $old      = (string) ini_get('display_errors');
        ini_set('display_errors', $displayErrors ? '1' : '0');

        ob_start();

        try {
            config(Exceptions::class)->handler($status, $exception)->handle($exception, $request, $response, $status, 1);
        } finally {
            ob_end_clean();
            ini_set('display_errors', $old);
            $request->removeHeader('X-Inertia');
        }

        return $response;
    }

    private function assertReactError(ResponseInterface $response, int $status): void
    {
        $this->assertSame($status, $response->getStatusCode());
        $this->assertSame('true', $response->getHeaderLine('X-Inertia'));

        $page = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('App/Error', $page['component']);
        $this->assertSame($status, $page['props']['status']);
        $this->assertArrayHasKey('notFoundTitle', $page['props']['t']['App']);
    }
}
