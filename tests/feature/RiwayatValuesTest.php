<?php

declare(strict_types=1);

use App\Models\UserModel;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Modules\Riwayat\Libraries\AuditPresenter;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;

/**
 * Riwayat detail: stored codes, 0/1 flags, dates and ids of other rows read as plain Indonesian.
 *
 * @internal
 */
final class RiwayatValuesTest extends CIUnitTestCase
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

    private function admin(): User
    {
        $users = model(UserModel::class, false);
        $users->save(new User(['username' => 'uadmin', 'email' => 'admin@example.test', 'password' => 'Rahasia-Kuat-2027', 'full_name' => 'Siti Aminah']));
        $user = $users->findById($users->getInsertID());
        $user->addGroup('admin');

        return $user;
    }

    public function testCodesUseTheLabelsOfTheApp(): void
    {
        $presenter = new AuditPresenter();
        $school    = ['subject' => 'ref_sekolah', 'event' => 'schools_imported'];

        $this->assertSame('Berkas impor', $presenter->format('source', 'import', $school));
        $this->assertSame('Daftar nasional', $presenter->format('source', 'nasional', $school));
        $this->assertSame('Swasta', $presenter->format('ownership', 'swasta', $school));
        $this->assertSame('Sudah diperiksa', $presenter->format('status', 'verified', ['subject' => 'registrations', 'event' => 'updated']));
        $this->assertSame('Menunggu diperiksa', $presenter->format('status', 'diunggah', ['subject' => 'student_documents', 'event' => 'document_uploaded']));
        // The same column means something else for a test schedule change.
        $this->assertSame('Dijadwalkan ulang', $presenter->format('status', 'rescheduled', ['subject' => 'registrations', 'event' => 'test_moved']));
        $this->assertSame('Disiapkan', $presenter->format('status', 'draft', ['subject' => 'academic_years']));
        $this->assertSame('Daftar sendiri', $presenter->format('method', 'mandiri'));
        $this->assertSame('Formulir di website', $presenter->format('channel', 'public'));
        $this->assertSame('Ibu', $presenter->format('contact_phone_owner', 'mother'));
        $this->assertSame('Ayah', $presenter->format('relation', 'father'));
        $this->assertSame('Laki-laki', $presenter->format('gender', 'L'));
        $this->assertSame('Tutup pendaftaran online', $presenter->format('quota_mode', 'close'));
        $this->assertSame('Diserahkan ke sekolah', $presenter->format('kind', 'paper'));
        $this->assertSame('Saat daftar ulang', $presenter->format('due_self', 'reregistration'));

        // Unknown codes and statuses of subjects without labels stay as stored.
        $this->assertSame('baru_sekali', $presenter->format('source', 'baru_sekali'));
        $this->assertSame('ditunda', $presenter->format('status', 'ditunda', ['subject' => 'site_news']));
    }

    public function testFlagsDatesAndIdsReadPlainly(): void
    {
        $presenter = new AuditPresenter();

        // Pendaftaran's flag list must survive merging with the lists of other modules.
        $this->assertSame('Ya', AuditPresenter::fromConfig()->format('possible_duplicate', 1));
        $this->assertSame('Tidak', $presenter->format('is_published', '0'));
        $this->assertSame('Tidak', $presenter->format('has_guardian', 0));
        $this->assertSame('1 Januari 2014', $presenter->format('birth_date', '2014-01-01'));
        $this->assertSame('#3', $presenter->format('wave_id', 3));
        $this->assertSame('Gelombang 1', $presenter->format('wave_id', 3, ['ids' => ['registration_waves' => ['3' => 'Gelombang 1']]]));
        $this->assertSame('#4 (sudah dihapus)', $presenter->format('wave_id', '4', ['ids' => ['registration_waves' => []]]));

        $this->assertSame([], $presenter->idNames(['new_values' => json_encode(['name' => 'x', 'count' => 4])]));
    }

    public function testModulesCanAddValueLabels(): void
    {
        $presenter = new AuditPresenter([], ['values' => ['site_news.status' => 'Status.applicant']]);

        $this->assertSame('Terdaftar', $presenter->format('status', 'registered', ['subject' => 'site_news']));
    }

    public function testDetailNamesReferencedRowsAndStaff(): void
    {
        $admin = $this->admin();
        $db    = db_connect();
        $db->table('academic_years')->insert(['code' => '2031/2032', 'name' => 'Tahun Ajaran 2031/2032', 'status' => 'draft']);
        $year = (int) $db->insertID();
        $db->table('test_rooms')->insert(['name' => 'Ruang 1', 'capacity' => 20, 'sort_order' => 1, 'is_active' => 1]);
        $room = (int) $db->insertID();
        $db->table('test_sessions')->insert(['academic_year_id' => $year, 'test_date' => '2027-01-13', 'starts_at' => '07:30:00', 'ends_at' => '09:30:00', 'room_id' => $room, 'quota' => 20, 'is_active' => 1]);
        $session = (int) $db->insertID();

        $db->table('audit_logs')->insert([
            'user_id'      => $admin->id,
            'event'        => 'test_moved',
            'subject_type' => 'registrations',
            'subject_id'   => '1',
            'old_values'   => json_encode(['status' => 'pending', 'session_id' => '999', 'academic_year_id' => $year]),
            'new_values'   => json_encode(['status' => 'rescheduled', 'session_id' => $session, 'assigned_by' => $admin->id]),
            'created_at'   => '2027-01-10 09:30:00',
        ]);
        $id = (int) $db->insertID();

        $this->assertInertia($this->actingAs($admin)->get('admin/riwayat/' . $id), 'Riwayat/Detail', function (array $props) use ($session): void {
            $changes = array_column($props['changes'], null, 'field');

            $this->assertSame('Belum tes', $changes['status']['old']);
            $this->assertSame('Dijadwalkan ulang', $changes['status']['new']);
            $this->assertSame('#999 (sudah dihapus)', $changes['session_id']['old']);
            $this->assertSame(tanggal_indo('2027-01-13') . ' 07.30 · Ruang 1', $changes['session_id']['new']);
            $this->assertSame('Tahun Ajaran 2031/2032', $changes['academic_year_id']['old']);
            $this->assertSame('Siti Aminah', $changes['assigned_by']['new']);
            $this->assertNotSame((string) $session, $changes['session_id']['new']);
        });
    }
}
