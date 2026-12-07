<?php

declare(strict_types=1);

use CodeIgniter\Config\Factories;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\SiteURI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Security\Exceptions\SecurityException;
use CodeIgniter\Security\Security;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;
use Config\Security as SecurityConfig;

/**
 * CSRF for Inertia requests (plan 1.2): the client sends the XSRF-TOKEN cookie back as X-XSRF-TOKEN,
 * which CI4's session-mode CSRF check accepts (Config\Security::$headerName).
 *
 * @internal
 */
final class InertiaCsrfTest extends CIUnitTestCase
{
    private function request(string $header, string $value): IncomingRequest
    {
        $request = new IncomingRequest(new App(), new SiteURI(new App(), 'admin/simpan'), null, new UserAgent());

        return $request->withMethod('POST')->setHeader($header, $value);
    }

    public function testHeaderTokenIsAccepted(): void
    {
        $security = new Security(config(SecurityConfig::class));
        $token    = $security->getHash();

        $this->assertInstanceOf(Security::class, $security->verify($this->request('X-XSRF-TOKEN', $token)));
    }

    public function testWrongTokenIsRefused(): void
    {
        $security = new Security(config(SecurityConfig::class));
        $security->getHash();

        $this->expectException(SecurityException::class);
        $security->verify($this->request('X-XSRF-TOKEN', str_repeat('0', 32)));
    }

    protected function tearDown(): void
    {
        Factories::reset('config');
        parent::tearDown();
    }
}
