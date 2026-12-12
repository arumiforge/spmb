<?php

declare(strict_types=1);

use App\Libraries\Inertia\Inertia;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\Database\FastDatabase;
use Tests\Support\Inertia\InertiaTestController;
use Tests\Support\InertiaAssertions;
use Tests\Support\ViewerAccounts;

/**
 * The in-house Inertia adapter (D-132, plan 1.2): first visit and Inertia visit, lazy, optional and always
 * props, partial reloads, asset version 409, 303 redirects, errors, flash, shared props, translations,
 * location visits, the CSRF cookie and the React dashboard at /admin.
 *
 * @internal
 */
final class InertiaAdapterTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;
    use ViewerAccounts;

    private const C = '\\' . InertiaTestController::class;

    protected $namespace;
    protected $refresh = true;

    protected function setUp(): void
    {
        parent::setUp();
        InertiaTestController::$calls = [];
        service('inertia')->flushShared();
        service('inertia')->setVersion('v1');
        $this->routes = null;
        $this->withRoutes([
            ['get', 'inertia-test/page', self::C . '::page'],
            ['put', 'inertia-test/save', self::C . '::save'],
            ['post', 'inertia-test/save', self::C . '::save'],
            ['get', 'inertia-test/away', self::C . '::away'],
        ]);
    }

    protected function tearDown(): void
    {
        service('inertia')->flushShared();
        service('inertia')->setVersion(null);
        parent::tearDown();
    }

    public function testFirstVisitReturnsTheRootViewWithThePageObject(): void
    {
        $result = $this->get('inertia-test/page');

        $page = $this->assertInertia($result, 'Test/Page', function (array $props): void {
            $this->assertSame('nilai', $props['plain']);
            $this->assertSame(['inner' => 'dalam'], $props['nested']);
            $this->assertSame('malas', $props['lazy']);
            $this->assertSame('selalu', $props['always']);
            $this->assertArrayNotHasKey('optional', $props);
            $this->assertSame('</script><script>alert(1)</script> & "kutip"', $props['script']);
        });

        $body = (string) $result->response()->getBody();
        $this->assertStringContainsString('<div id="app"></div>', $body);
        $this->assertStringContainsString('<html lang="id" dir="ltr">', $body);
        $this->assertStringContainsString('--brand:#', $body);
        // The page JSON can never close its script tag.
        $this->assertSame(1, preg_match('#<script data-page="app" type="application/json">[^<]*</script>#', $body));
        $this->assertStringNotContainsString('<script>alert(1)', $body);
        $this->assertStringStartsWith('text/html', $result->response()->getHeaderLine('Content-Type'));
        $this->assertSame('/inertia-test/page', $page['url']);
        $this->assertSame('v1', $page['version']);
        $this->assertFalse($page['encryptHistory']);
        $this->assertSame([], $page['flash']);
        $this->assertSame(0, InertiaTestController::$calls['optional'] ?? 0);
    }

    public function testInertiaVisitReturnsJson(): void
    {
        $result = $this->withHeaders($this->inertiaHeaders())->get('inertia-test/page?halaman=2');

        $this->assertSame('true', $result->response()->getHeaderLine('X-Inertia'));
        $this->assertStringStartsWith('application/json', $result->response()->getHeaderLine('Content-Type'));
        $page = $this->assertInertia($result, 'Test/Page');
        $this->assertSame('/inertia-test/page?halaman=2', $page['url']);
        $this->assertStringNotContainsString('<html', (string) $result->response()->getBody());
    }

    public function testPartialReloadSendsOnlyTheNamedPropsPlusAlwaysProps(): void
    {
        $result = $this->withHeaders($this->inertiaHeaders([
            'X-Inertia-Partial-Component' => 'Test/Page',
            'X-Inertia-Partial-Data'      => 'plain, optional',
        ]))->get('inertia-test/page');

        $this->assertInertia($result, 'Test/Page', function (array $props): void {
            $this->assertSame(['always', 'errors', 'optional', 'plain'], $this->sortedKeys($props));
            $this->assertSame('opsional', $props['optional']);
        });
        // Props that were not asked for are never evaluated.
        $this->assertSame(0, InertiaTestController::$calls['lazy'] ?? 0);
        $this->assertSame(1, InertiaTestController::$calls['optional']);
    }

    public function testPartialReloadExcept(): void
    {
        $result = $this->withHeaders($this->inertiaHeaders([
            'X-Inertia-Partial-Component' => 'Test/Page',
            'X-Inertia-Partial-Except'    => 'lazy,menu,always',
        ]))->get('inertia-test/page');

        $this->assertInertia($result, 'Test/Page', function (array $props): void {
            $this->assertArrayNotHasKey('lazy', $props);
            $this->assertArrayNotHasKey('menu', $props);
            $this->assertArrayNotHasKey('optional', $props);
            // Always props survive an exclusion too.
            $this->assertSame('selalu', $props['always']);
            $this->assertArrayHasKey('plain', $props);
            $this->assertArrayHasKey('school', $props);
        });
    }

    public function testPartialHeadersForAnotherComponentAreIgnored(): void
    {
        $result = $this->withHeaders($this->inertiaHeaders([
            'X-Inertia-Partial-Component' => 'Other/Page',
            'X-Inertia-Partial-Data'      => 'plain',
        ]))->get('inertia-test/page');

        $this->assertInertia($result, 'Test/Page', function (array $props): void {
            $this->assertArrayHasKey('lazy', $props);
            $this->assertArrayHasKey('school', $props);
            $this->assertArrayNotHasKey('optional', $props);
        });
    }

    public function testOldAssetVersionGets409WithTheLocation(): void
    {
        $result = $this->withSession(['message' => 'Tersimpan.', '__ci_vars' => ['message' => 'new']])
            ->withHeaders($this->inertiaHeaders(['X-Inertia-Version' => 'lama']))
            ->get('inertia-test/page?a=1');

        $result->assertStatus(409);
        $this->assertSame(site_url('inertia-test/page?a=1'), $result->response()->getHeaderLine('X-Inertia-Location'));
        // The flash message survives for the full reload.
        $this->assertSame('new', $_SESSION['__ci_vars']['message'] ?? null);
    }

    public function testVersionIsNotCheckedOnPosts(): void
    {
        $this->withHeaders($this->inertiaHeaders(['X-Inertia-Version' => 'lama']))->post('inertia-test/save')->assertStatus(302);
    }

    public function testRedirectAfterPutBecomes303ForInertia(): void
    {
        $this->withHeaders($this->inertiaHeaders())->put('inertia-test/save')->assertStatus(303);
    }

    public function testRedirectAfterPostStays302(): void
    {
        $this->withHeaders($this->inertiaHeaders())->post('inertia-test/save')->assertStatus(302);
    }

    public function testJsonBodyOfAnInertiaVisitArrivesAsFormValues(): void
    {
        $this->withHeaders($this->inertiaHeaders(['Content-Type' => 'application/json']))
            ->withBodyFormat('json')
            ->post('inertia-test/save', ['nama' => 'Kelas Reguler', 'kode' => 1, 'aktif' => true, 'wajib' => false, 'catatan' => null, 'isian' => ['nisn' => 'required']])
            ->assertStatus(302);

        $this->assertSame(
            ['nama' => 'Kelas Reguler', 'kode' => '1', 'aktif' => '1', 'wajib' => '0', 'catatan' => '', 'isian' => ['nisn' => 'required']],
            InertiaTestController::$calls['post'],
        );
    }

    public function testRedirectWithoutInertiaStays302(): void
    {
        $this->put('inertia-test/save')->assertStatus(302);
    }

    public function testErrorsAndFlashFromTheSession(): void
    {
        $result = $this->withSession([
            'errors'                => ['nama' => 'Nama wajib diisi.'],
            '_ci_validation_errors' => ['nisn' => 'NISN harus 10 angka.'],
            'message'               => 'Tersimpan.',
            '__ci_vars'             => ['errors' => 'new', '_ci_validation_errors' => 'new', 'message' => 'new'],
        ])->get('inertia-test/page');

        $page = $this->assertInertia($result, 'Test/Page', function (array $props): void {
            $this->assertSame(['nisn' => 'NISN harus 10 angka.', 'nama' => 'Nama wajib diisi.'], $props['errors']);
        });
        $this->assertSame(['message' => 'Tersimpan.'], $page['flash']);
    }

    public function testErrorBagNestsTheErrors(): void
    {
        $result = $this->withSession(['errors' => ['nama' => 'Nama wajib diisi.'], '__ci_vars' => ['errors' => 'new']])
            ->withHeaders($this->inertiaHeaders(['X-Inertia-Error-Bag' => 'profil']))
            ->get('inertia-test/page');

        $this->assertInertia($result, 'Test/Page', function (array $props): void {
            $this->assertSame(['profil' => ['nama' => 'Nama wajib diisi.']], $props['errors']);
        });
    }

    public function testSharedPropsTranslationsAndLocale(): void
    {
        Inertia::share('tahun', static fn (): string => '2027/2028');
        Inertia::share(['plain' => 'ditimpa halaman']);

        $result = $this->get('inertia-test/page');

        $this->assertInertia($result, 'Test/Page', function (array $props): void {
            $this->assertSame('2027/2028', $props['tahun']);
            // Page props win over shared props with the same name.
            $this->assertSame('nilai', $props['plain']);
            $this->assertSame('Dasbor', $props['t']['App']['dashboard']);
            $this->assertSame('id', $props['locale']);
            $this->assertSame('ltr', $props['dir']);
            $this->assertNull($props['auth']['user']);
            $this->assertSame([], $props['can']);
            $this->assertSame([], $props['menu']);
            $this->assertSame((string) setting('School.name'), $props['school']['name']);
            $this->assertMatchesRegularExpression('/^#[0-9a-fA-F]{3,6}$/', $props['school']['primaryColor']);
            $this->assertContains('Pendaftaran', $props['features']);
        });
    }

    public function testLocationVisit(): void
    {
        $result = $this->withHeaders($this->inertiaHeaders())->get('inertia-test/away');
        $result->assertStatus(409);
        $this->assertSame('https://example.test/berkas.pdf', $result->response()->getHeaderLine('X-Inertia-Location'));
    }

    public function testLocationWithoutInertiaIsARedirect(): void
    {
        $this->get('inertia-test/away')->assertRedirectTo('https://example.test/berkas.pdf');
    }

    public function testCsrfCookieMirrorsTheSessionToken(): void
    {
        $result = $this->get('inertia-test/page');

        $cookie = $result->response()->getCookie('XSRF-TOKEN');
        $this->assertNotNull($cookie);
        $this->assertSame(csrf_hash(), $cookie->getValue());
        $this->assertFalse($cookie->isHTTPOnly());
        $this->assertSame('X-XSRF-TOKEN', config('Security')->headerName);
    }

    public function testInertiaVisitBecomesThePreviousUrl(): void
    {
        $this->withHeaders($this->inertiaHeaders())->get('inertia-test/page?langkah=2');

        $this->assertSame(site_url('inertia-test/page?langkah=2'), $_SESSION['_ci_previous_url'] ?? null);
    }

    public function testReactDashboardNeedsSignIn(): void
    {
        $this->get('admin')->assertRedirect();
    }

    public function testReactDashboardRendersThroughInertia(): void
    {
        $user = $this->viewer('kepala');

        $html = $this->actingAs($user)->get('admin');
        $this->assertInertia($html, 'App/Dashboard', function (array $props): void {
            $this->assertSame('Selamat datang, Kepala Test.', $props['greeting']);
            $this->assertSame('Dasbor', $props['title']);
            $this->assertSame([['label' => 'Dasbor']], $props['breadcrumbs']);
            $this->assertSame(site_url('admin/profil/kata-sandi'), $props['urls']['password']);
            $this->assertSame(['on' => false, 'url' => site_url('admin/profil/verifikasi-dua-langkah')], $props['twoFactor']);
            $this->assertSame('Dasbor', $props['t']['App']['dashboard']);
            $this->assertSame('Kepala Test', $props['auth']['user']['name']);
            $this->assertContains('dasbor.view', $props['can']);
            $this->assertNotContains('pengguna.manage', $props['can']);
            $this->assertSame('Dasbor', $props['menu'][0]['items'][0]['label']);
        });
        $this->assertStringContainsString('<div id="app"></div>', (string) $html->response()->getBody());
    }

    public function testReactDashboardAnswersInertiaVisitsWithJson(): void
    {
        $json = $this->actingAs($this->viewer('kepala'))->withHeaders($this->inertiaHeaders())->get('admin');
        $this->assertSame('true', $json->response()->getHeaderLine('X-Inertia'));
        $this->assertInertia($json, 'App/Dashboard');
    }

    public function testReactDashboardChecksThePermission(): void
    {
        $result = $this->actingAs($this->viewer('tamu', ['pendaftar.view']))->get('admin');

        $this->assertNotSame(200, $result->response()->getStatusCode());
    }

    /**
     * @param array<string, mixed> $props
     *
     * @return list<string>
     */
    private function sortedKeys(array $props): array
    {
        $keys = array_keys($props);
        sort($keys);

        return $keys;
    }
}
