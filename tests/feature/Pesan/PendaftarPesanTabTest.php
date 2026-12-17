<?php

declare(strict_types=1);

use App\Libraries\ModuleRegistry;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;
use Modules\Pesan\Libraries\Drivers\Drivers;
use Modules\Pesan\Libraries\Drivers\FakeDriver;
use Modules\Pesan\Models\NotificationTemplateModel;
use Modules\Pesan\Services\MessageQueue;
use Modules\Pesan\Services\RecipientQuery;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Pendaftaran\RegistrationFixtures;

/**
 * The Pesan tab of the registration page (D-158): the child's messages newest first with "Kirim ulang" on failed
 * ones and a link to Kirim Pesan with the child picked; hidden while the module is off or without pesan.kirim.
 *
 * @internal
 */
final class PendaftarPesanTabTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;
    use RegistrationFixtures;

    protected $namespace;
    protected $refresh = true;

    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
        Services::resetSingle('auth');
        Drivers::use(new FakeDriver());
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
        Drivers::useDefault();
        Services::resetSingle('modules');
        Services::resetSingle('auth');
        parent::tearDown();
    }

    private function staff(string $group): User
    {
        $user = $this->makeStaff($group);
        $user->activate();

        return $user;
    }

    public function testTabListsTheChildsMessages(): void
    {
        $budi     = $this->makeRegistration();
        $other    = $this->makeRegistration();
        $model    = model(NotificationTemplateModel::class, false);
        $template = $model->find($model->insert(['code' => 'uji_tab', 'name' => 'Pengingat berkas', 'body' => 'Halo {nama}', 'is_active' => 1]));
        $rows     = (new RecipientQuery())->rows(['filters' => [], 'ids' => [(int) $budi['id'], (int) $other['id']]]);
        (new MessageQueue())->queueManual($template, $rows, [], null, null);
        db_connect()->table('notifications')->where('registration_id', $budi['id'])->update(['status' => 'failed', 'error' => 'Layanan sibuk']);

        $this->assertInertia($this->actingAs($this->staff('panitia'))->get('admin/pendaftar/' . $budi['id']), 'Pendaftaran/Admin/Detail', function (array $props) use ($budi): void {
            $this->assertNotNull($props['messages']);
            $this->assertCount(1, $props['messages']['items']);
            $item = $props['messages']['items'][0];
            $this->assertSame('Pengingat berkas', $item['template']);
            $this->assertSame('Gagal', $item['statusLabel']);
            $this->assertSame('Layanan sibuk', $item['error']);
            $this->assertNotNull($item['retryUrl']);
            $this->assertSame(url_to('kirim-pesan') . '?pilih=' . $budi['id'], $props['messages']['links']['send']);
            $this->assertTrue($props['messages']['connected']);
            $this->assertSame('Pesan', $props['t']['Pesan']['tab'] ?? null);
            $this->assertNotNull($props['whatsapp'], 'the ready-message card stays');
        });
    }

    public function testTabIsHiddenWithoutPermissionOrModule(): void
    {
        $budi = $this->makeRegistration();

        $this->assertInertia($this->actingAs($this->staff('pimpinan'))->get('admin/pendaftar/' . $budi['id']), 'Pendaftaran/Admin/Detail', function (array $props): void {
            $this->assertNull($props['messages']);
        });

        $_SESSION = [];
        Services::resetSingle('auth');
        Services::injectMock('modules', new ModuleRegistry(APPPATH . 'Modules', config('Features')->core, ['Pesan']));

        $this->assertInertia($this->actingAs($this->staff('admin'))->get('admin/pendaftar/' . $budi['id']), 'Pendaftaran/Admin/Detail', function (array $props): void {
            $this->assertNull($props['messages']);
        });
    }
}
