<?php

declare(strict_types=1);

use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Modules\Tes\Models\TestRoomModel;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Tes\TesFixtures;
use Tests\Support\Tes\TesJadwalHelpers;

/**
 * Test rooms (React page Tes/Ruang, overhaul stage 9): permissions (tes.atur), the list props, add and edit
 * (dialog routes), (de)activation and delete only while no session uses the room. Writes are audited.
 *
 * @internal
 */
final class TesJadwalRuangTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;
    use TesFixtures;
    use TesJadwalHelpers;

    protected $namespace;
    protected $refresh = true;

    public function testPermissions(): void
    {
        $roomId = $this->makeRoom();
        $routes = [
            ['get', 'admin/tes/ruang'],
            ['get', 'admin/tes/ruang/tambah'],
            ['post', 'admin/tes/ruang/tambah'],
            ['get', 'admin/tes/ruang/' . $roomId . '/ubah'],
            ['post', 'admin/tes/ruang/' . $roomId . '/ubah'],
            ['post', 'admin/tes/ruang/' . $roomId . '/nonaktifkan'],
            ['post', 'admin/tes/ruang/' . $roomId . '/aktifkan'],
            ['post', 'admin/tes/ruang/' . $roomId . '/hapus'],
        ];
        // tes.atur belongs to Admin Sekolah only (D-130); Panitia and Petugas Tes keep attendance.
        $denied = [$this->makeStaff('panitia'), $this->makeStaff('petugas_tes')];

        foreach ($routes as [$method, $url]) {
            $this->resetTesVisitor();
            $this->{$method}($url)->assertRedirectTo(site_url('masuk'));

            foreach ($denied as $user) {
                $this->actingAs($user)->{$method}($url)->assertRedirectTo(site_url('admin/akses-ditolak'));
            }
        }

        $this->assertNotNull(model(TestRoomModel::class)->find($roomId), 'denied requests change nothing');
        $this->assertInertia($this->actingAs($this->makeStaff('admin'))->get('admin/tes/ruang'), 'Tes/Ruang');
    }

    public function testListProps(): void
    {
        $used   = $this->makeRoom(['name' => 'Ruang Mawar', 'capacity' => 24, 'location' => 'Gedung B', 'sort_order' => 2]);
        $unused = $this->makeRoom(['name' => 'Aula', 'capacity' => 40, 'location' => null, 'sort_order' => 1, 'is_active' => 0]);
        $this->makeSession(['room_id' => $used]);
        $this->makeSession(['room_id' => $used, 'starts_at' => '10:00:00', 'ends_at' => '12:00:00']);

        $this->assertInertia($this->actingAs($this->makeStaff('admin'))->get('admin/tes/ruang'), 'Tes/Ruang', function (array $props) use ($used, $unused): void {
            $this->assertSame('Ruang Tes', $props['title']);
            $this->assertSame(['Dasbor', 'Tes', 'Ruang Tes'], array_column($props['breadcrumbs'], 'label'));
            $this->assertNull($props['editing']);
            $this->assertSame(['Aula', 'Ruang Mawar'], array_column($props['rooms'], 'name'), 'display order');
            $this->assertSame([
                'id'        => $used,
                'name'      => 'Ruang Mawar',
                'capacity'  => 24,
                'location'  => 'Gedung B',
                'sortOrder' => 2,
                'active'    => true,
                'sessions'  => 2,
                'links'     => [
                    'update' => site_url('admin/tes/ruang/' . $used . '/ubah'),
                    'toggle' => site_url('admin/tes/ruang/' . $used . '/nonaktifkan'),
                    'delete' => null,
                ],
            ], $props['rooms'][1]);
            $this->assertFalse($props['rooms'][0]['active']);
            $this->assertSame('', $props['rooms'][0]['location']);
            $this->assertSame(site_url('admin/tes/ruang/' . $unused . '/aktifkan'), $props['rooms'][0]['links']['toggle']);
            $this->assertSame(site_url('admin/tes/ruang/' . $unused . '/hapus'), $props['rooms'][0]['links']['delete']);
            $this->assertSame(999, $props['limits']['capacityMax']);
            $this->assertSame(site_url('admin/tes/ruang/tambah'), $props['links']['create']);
            $this->assertSame('Belum ada ruang tes', $props['t']['TesJadwal']['roomEmptyTitle']);
        });
    }

    public function testDialogRoutesOpenTheDialog(): void
    {
        $admin  = $this->makeStaff('admin');
        $roomId = $this->makeRoom();

        $this->assertInertia($this->actingAs($admin)->get('admin/tes/ruang/tambah'), 'Tes/Ruang', function (array $props): void {
            $this->assertSame('new', $props['editing']);
        });
        $this->assertInertia($this->actingAs($admin)->get('admin/tes/ruang/' . $roomId . '/ubah'), 'Tes/Ruang', function (array $props) use ($roomId): void {
            $this->assertSame($roomId, $props['editing']);
        });
        $this->actingAs($admin)->get('admin/tes/ruang/999/ubah')->assertRedirectTo(site_url('admin/tes/ruang'));
    }

    public function testEmptyList(): void
    {
        $this->assertInertia($this->actingAs($this->makeStaff('admin'))->get('admin/tes/ruang'), 'Tes/Ruang', function (array $props): void {
            $this->assertSame([], $props['rooms']);
        });
    }

    public function testAdminCreatesAndEditsRoom(): void
    {
        $admin  = $this->makeStaff('admin');
        $result = $this->actingAs($admin)->post('admin/tes/ruang/tambah', [
            'name' => 'Lab Komputer', 'capacity' => '24', 'location' => 'Gedung B', 'sort_order' => '3', 'is_active' => '1',
        ]);
        $result->assertRedirectTo(site_url('admin/tes/ruang'));
        $result->assertSessionHas('message', 'Ruang Lab Komputer berhasil disimpan.');

        $room = model(TestRoomModel::class)->where('name', 'Lab Komputer')->first();
        $this->assertSame(['24', 'Gedung B', '3', '1'], [(string) $room['capacity'], $room['location'], (string) $room['sort_order'], (string) $room['is_active']]);
        $this->seeInDatabase('audit_logs', ['event' => 'created', 'subject_type' => 'test_rooms']);

        $this->resetTesVisitor();
        $this->actingAs($admin)->post('admin/tes/ruang/' . $room['id'] . '/ubah', [
            'name' => 'Lab Komputer 1', 'capacity' => '30', 'location' => '', 'sort_order' => '', 'is_active' => '0',
        ])->assertRedirectTo(site_url('admin/tes/ruang'));

        $room = model(TestRoomModel::class)->find($room['id']);
        $this->assertSame(['Lab Komputer 1', '30', null, '0'], [$room['name'], (string) $room['capacity'], $room['location'], (string) $room['is_active']]);
        $this->seeInDatabase('audit_logs', ['event' => 'updated', 'subject_type' => 'test_rooms', 'subject_id' => (string) $room['id']]);
    }

    public function testInvalidRoomsAreRefused(): void
    {
        $admin = $this->makeStaff('admin');
        $this->makeRoom(['name' => 'Aula']);

        $this->actingAs($admin)->post('admin/tes/ruang/tambah', ['name' => '', 'capacity' => '0'])->assertSessionHas('errors');
        $this->assertStringContainsString('1 sampai 999', session('errors')['capacity']);

        $this->resetTesVisitor();
        $this->actingAs($admin)->post('admin/tes/ruang/tambah', ['name' => 'Ruang Besar', 'capacity' => '1000'])->assertSessionHas('errors');

        $this->resetTesVisitor();
        $this->actingAs($admin)->post('admin/tes/ruang/tambah', ['name' => 'aula', 'capacity' => '40'])->assertSessionHas('errors');
        $this->assertStringContainsString('sudah dipakai', session('errors')['name']);
        $this->assertSame(1, model(TestRoomModel::class)->countAllResults());
    }

    public function testDeactivateActivateAndDelete(): void
    {
        $admin  = $this->makeStaff('admin');
        $roomId = $this->makeRoom(['name' => 'Ruang 5']);

        $this->actingAs($admin)->post('admin/tes/ruang/' . $roomId . '/nonaktifkan')->assertSessionHas('message');
        $this->assertSame('0', (string) model(TestRoomModel::class)->find($roomId)['is_active']);
        $this->seeInDatabase('audit_logs', ['event' => 'updated', 'subject_type' => 'test_rooms', 'subject_id' => (string) $roomId]);
        $this->actingAs($admin)->post('admin/tes/ruang/' . $roomId . '/aktifkan');
        $this->assertSame('1', (string) model(TestRoomModel::class)->find($roomId)['is_active']);

        $this->resetTesVisitor();
        $this->actingAs($admin)->post('admin/tes/ruang/' . $roomId . '/hapus')->assertSessionHas('message', 'Ruang Ruang 5 berhasil dihapus.');
        $this->assertNull(model(TestRoomModel::class)->find($roomId));
        $this->assertNotNull(model(TestRoomModel::class)->withDeleted()->find($roomId), 'soft delete');
        $this->seeInDatabase('audit_logs', ['event' => 'deleted', 'subject_type' => 'test_rooms', 'subject_id' => (string) $roomId]);

        $this->resetTesVisitor();
        $this->actingAs($admin)->post('admin/tes/ruang/' . $roomId . '/hapus')->assertSessionHas('error');
    }

    public function testRoomWithSessionsCannotBeDeleted(): void
    {
        $roomId = $this->makeRoom(['name' => 'Ruang 7']);
        $this->makeSession(['room_id' => $roomId]);

        $result = $this->actingAs($this->makeStaff('admin'))->post('admin/tes/ruang/' . $roomId . '/hapus');
        $result->assertRedirectTo(site_url('admin/tes/ruang'));
        $result->assertSessionHas('error');
        $this->assertStringContainsString('dipakai di 1 sesi', session('error'));
        $this->assertNotNull(model(TestRoomModel::class)->find($roomId));
    }
}
