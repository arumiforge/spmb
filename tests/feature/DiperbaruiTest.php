<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;

/**
 * The "sedang diperbarui" page (overhaul stage 3): the routes whose old PHP pages the new database
 * replaced keep their names and permission filters and show App/Updating until their React page arrives.
 *
 * @internal
 */
final class DiperbaruiTest extends CIUnitTestCase
{
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;

    protected $namespace;
    protected $refresh = true;

    public function testApplicantPagesAreBackInStageSix(): void
    {
        // /cek-status and the private link left the "sedang diperbarui" page in overhaul stage 6.
        $this->assertInertia($this->get('cek-status'), 'Pendaftaran/CekStatus');
        $this->get('tautan/abc123')->assertRedirectTo(site_url('cek-status'));
    }

    public function testNamedRoutesStillResolve(): void
    {
        foreach (['daftar', 'cek-status', 'pendaftar', 'pendaftar.tambah', 'berkas.antrean'] as $name) {
            $this->assertNotSame('', (string) url_to($name), $name);
        }
    }
}
