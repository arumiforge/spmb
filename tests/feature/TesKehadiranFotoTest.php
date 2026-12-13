<?php

declare(strict_types=1);

use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Modules\Berkas\Services\DocumentService;
use Modules\Pendaftaran\Models\RegistrationModel;
use Tests\Support\Berkas\BerkasTestHelpers;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Tes\TesFixtures;

/**
 * The read-only card photo for the face check while scanning (stage 9 follow-up, overhaul stage 10): staff with
 * tes.kehadiran only (Petugas Tes) see the photo of a seated participant through `tes.kehadiran.foto`, never of
 * someone without a seat or a cancelled registration, and the scan panel carries the photo's address.
 *
 * @internal
 */
final class TesKehadiranFotoTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use BerkasTestHelpers, TesFixtures {
        BerkasTestHelpers::makeUser insteadof TesFixtures;
    }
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
        $this->seedTypes();
        service('routes')->loadRoutes();
    }

    protected function tearDown(): void
    {
        $this->removeStoredFiles();
        parent::tearDown();
    }

    private function officer(string $group = 'petugas_tes'): User
    {
        $user = $this->makeStaff($group);
        $user->activate();

        return $user;
    }

    /**
     * A seated participant of a session running today, with an uploaded card photo.
     *
     * @return array{0: int, 1: int} registration id, session id
     */
    private function seatedWithPhoto(): array
    {
        $registration = $this->makeRegistration(['full_name' => 'Budi Santoso']);
        (new DocumentService())->upload($registration, $this->type('foto'), $this->tmpCopy('camera-rotated.jpg'), 'foto-saya.jpg', null);
        $session = $this->makeSession(['test_date' => date('Y-m-d'), 'starts_at' => '00:00:00', 'ends_at' => '23:59:59']);
        $this->makeAssignment((int) $registration['id'], $session, ['seat_number' => 2]);

        return [(int) $registration['id'], $session];
    }

    public function testPetugasTesSeesTheCardPhotoOfASeatedParticipant(): void
    {
        [$id, $session] = $this->seatedWithPhoto();
        $officer        = $this->officer();

        $result = $this->actingAs($officer)->get('admin/tes/kehadiran/foto/' . $id);
        $result->assertOK();
        $result->assertHeader('Content-Type', 'image/jpeg');
        $result->assertHeader('Cache-Control', 'private, no-store');
        $this->assertStringStartsWith("\xFF\xD8", (string) $result->response()->getBody());

        $this->assertInertia($this->actingAs($officer)->get('admin/tes/kehadiran/sesi/' . $session . '?peserta=' . $id), 'Tes/KehadiranSesi', function (array $props) use ($id): void {
            $this->assertSame(site_url('admin/tes/kehadiran/foto/' . $id), $props['scan']['applicant']['photo']);
        });
    }

    public function testNoPhotoWithoutSeatPhotoOrPermission(): void
    {
        [$id] = $this->seatedWithPhoto();

        // Guests and staff without tes.kehadiran.
        $this->get('admin/tes/kehadiran/foto/' . $id)->assertRedirectTo(site_url('masuk'));
        $this->actingAs($this->officer('pimpinan'))->get('admin/tes/kehadiran/foto/' . $id)->assertRedirectTo(site_url('admin/akses-ditolak'));

        $officer = $this->officer();

        // Someone without a test seat, or without a photo.
        $unseated = $this->makeRegistration();
        (new DocumentService())->upload($unseated, $this->type('foto'), $this->tmpCopy('camera-rotated.jpg'), 'foto.jpg', null);
        $this->actingAs($officer)->get('admin/tes/kehadiran/foto/' . $unseated['id'])->assertStatus(404);

        $noPhoto = $this->makeRegistration();
        $this->makeAssignment((int) $noPhoto['id'], $this->makeSession(), []);
        $this->actingAs($officer)->get('admin/tes/kehadiran/foto/' . $noPhoto['id'])->assertStatus(404);
        $this->actingAs($officer)->get('admin/tes/kehadiran/foto/999999')->assertStatus(404);

        // A cancelled registration.
        model(RegistrationModel::class, false)->update($id, ['status' => 'cancelled']);
        $this->actingAs($officer)->get('admin/tes/kehadiran/foto/' . $id)->assertStatus(404);
    }
}
