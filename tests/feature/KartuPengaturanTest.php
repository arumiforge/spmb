<?php

declare(strict_types=1);

use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Kartu\KartuFixtures;

/**
 * Card settings (/admin/pengaturan/kartu, React page Kartu/Pengaturan): availability rule (D-035),
 * header and footer text. Permission pengaturan.pendaftaran.
 *
 * @internal
 */
final class KartuPengaturanTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;
    use KartuFixtures;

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
        foreach (['availableWhen', 'headerText', 'footerNote'] as $key) {
            setting()->forget('Kartu.' . $key);
        }

        parent::tearDown();
    }

    public function testGuestIsSentToSignIn(): void
    {
        $this->get('admin/pengaturan/kartu')->assertRedirectTo(site_url('masuk'));
        $this->post('admin/pengaturan/kartu', ['availableWhen' => 'verified'])->assertRedirectTo(site_url('masuk'));
    }

    public function testStaffWithoutPermissionIsTurnedAway(): void
    {
        $panitia = $this->makeUser('panitia');

        $this->actingAs($panitia)->get('admin/pengaturan/kartu')->assertRedirectTo(site_url('admin/akses-ditolak'));
        $this->actingAs($panitia)->post('admin/pengaturan/kartu', ['availableWhen' => 'verified', 'headerText' => 'X'])->assertRedirectTo(site_url('admin/akses-ditolak'));
        $this->assertSame('immediately', setting('Kartu.availableWhen'));
    }

    public function testAdminSeesTheSettings(): void
    {
        $this->assertInertia($this->actingAs($this->makeUser('admin'))->get('admin/pengaturan/kartu'), 'Kartu/Pengaturan', function (array $props): void {
            $this->assertSame('Pengaturan Kartu', $props['title']);
            $this->assertSame(['availableWhen' => 'immediately', 'headerText' => 'Kartu Pendaftaran Murid Baru', 'footerNote' => 'Bawa kartu ini saat tes dan daftar ulang.'], $props['values']);
            $this->assertSame(['immediately', 'verified'], $props['options']);
            $this->assertSame(['headerText' => 80, 'footerNote' => 150], $props['limits']);
            $this->assertSame(site_url('admin/pengaturan/kartu'), $props['action']);
            $this->assertSame('Langsung setelah mendaftar', $props['t']['Kartu']['availableImmediately']);
        });
    }

    public function testAdminChangesCardSettings(): void
    {
        $admin = $this->makeUser('admin');

        $result = $this->actingAs($admin)->post('admin/pengaturan/kartu', [
            'availableWhen' => 'verified',
            'headerText'    => 'Kartu Peserta PPDB',
            'footerNote'    => '  Datang 15 menit sebelum tes. ',
        ]);

        $result->assertRedirectTo(site_url('admin/pengaturan/kartu'));
        $result->assertSessionHas('message', lang('Kartu.saved'));
        $this->assertSame('verified', setting('Kartu.availableWhen'));
        $this->assertSame('Kartu Peserta PPDB', setting('Kartu.headerText'));
        $this->assertSame('Datang 15 menit sebelum tes.', setting('Kartu.footerNote'));
        $this->seeInDatabase('audit_logs', ['event' => 'settings_updated', 'subject_type' => 'settings', 'subject_id' => 'Kartu']);
    }

    public function testInvalidValuesAreRefused(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->post('admin/pengaturan/kartu', ['availableWhen' => 'kapan-saja', 'headerText' => '', 'footerNote' => str_repeat('x', 151)])
            ->assertSessionHas('errors', [
                'availableWhen' => lang('Kartu.availableWhenError'),
                'headerText'    => lang('Kartu.headerTextRequired'),
                'footerNote'    => lang('Kartu.tooLong', [150]),
            ]);
        $this->assertSame('immediately', setting('Kartu.availableWhen'));
        $this->dontSeeInDatabase('audit_logs', ['event' => 'settings_updated']);
    }

    public function testSavingTheSameValuesWritesNoAuditRow(): void
    {
        $this->actingAs($this->makeUser('admin'))->post('admin/pengaturan/kartu', [
            'availableWhen' => 'immediately', 'headerText' => 'Kartu Pendaftaran Murid Baru', 'footerNote' => 'Bawa kartu ini saat tes dan daftar ulang.',
        ])->assertRedirectTo(site_url('admin/pengaturan/kartu'));

        $this->dontSeeInDatabase('audit_logs', ['event' => 'settings_updated']);
    }
}
