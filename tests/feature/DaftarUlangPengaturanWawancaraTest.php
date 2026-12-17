<?php

declare(strict_types=1);

use App\Models\UserModel;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;
use Modules\DaftarUlang\Database\Seeds\DemoInterviewSeeder;
use Modules\DaftarUlang\Models\InterviewGuardianModel;
use Modules\DaftarUlang\Models\InterviewModel;
use Modules\Pendaftaran\Models\GuardianModel;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Pendaftaran\RegistrationFixtures;

/**
 * Pengaturan → Wawancara (overhaul stage 15, D-126): the three interview lists with usage counts; add, rename,
 * order, switch on or off, and delete only while unused (soft delete); income bands with optional amounts; audited.
 * Also the demo seeder that grants the interview permission to the demo Admin Sekolah only.
 *
 * @internal
 */
final class DaftarUlangPengaturanWawancaraTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;
    use RegistrationFixtures;

    private const URL = 'admin/pengaturan/wawancara';

    protected $namespace;
    protected $refresh = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fresh();
    }

    protected function tearDown(): void
    {
        $this->fresh();
        parent::tearDown();
    }

    private function fresh(): void
    {
        $_SESSION = [];
        Services::resetSingle('auth');
    }

    private function admin(): User
    {
        $user = $this->makeStaff('admin');
        $user->activate();

        return $user;
    }

    /**
     * Rows of a list as stored, in order.
     *
     * @return list<array<string, mixed>>
     */
    private static function stored(string $table, bool $withDeleted = false): array
    {
        $builder = db_connect()->table($table)->orderBy('sort_order')->orderBy('id');

        if (! $withDeleted) {
            $builder->where('deleted_at', null);
        }

        return $builder->get()->getResultArray();
    }

    /**
     * The current rows of a list as the page posts them.
     *
     * @return list<array<string, string>>
     */
    private static function posted(string $table): array
    {
        return array_map(static fn (array $row): array => [
            'id'     => (string) $row['id'],
            'label'  => (string) $row['label'],
            'min'    => $row['min_amount'] ?? '',
            'max'    => $row['max_amount'] ?? '',
            'active' => (string) $row['is_active'],
        ], self::stored($table));
    }

    /**
     * Uses an occupation in an interview answer.
     */
    private function useOccupation(int $occupationId): void
    {
        $registration = $this->makeRegistration();
        $guardian     = (int) model(GuardianModel::class, false)->insert(['student_id' => $registration['student_id'], 'relation' => 'father', 'name' => 'Ayah']);
        $interview    = (int) model(InterviewModel::class, false)->insert(['registration_id' => $registration['id'], 'status' => 'dalam_proses']);
        model(InterviewGuardianModel::class, false)->insert(['interview_id' => $interview, 'guardian_id' => $guardian, 'occupation_id' => $occupationId, 'income_status' => 'unknown']);
    }

    public function testPageShowsTheThreeListsWithUsage(): void
    {
        $first = self::stored('occupations')[0];
        $this->useOccupation((int) $first['id']);

        $this->assertInertia($this->actingAs($this->admin())->get(self::URL), 'DaftarUlang/PengaturanWawancara', function (array $props) use ($first): void {
            $this->assertSame(['pekerjaan', 'pendidikan', 'penghasilan'], array_column($props['lists'], 'key'));
            $this->assertSame(['Pekerjaan', 'Pendidikan', 'Rentang penghasilan'], array_column($props['lists'], 'title'));
            $this->assertSame([false, false, true], array_column($props['lists'], 'hasAmounts'));
            $this->assertSame(['id' => (int) $first['id'], 'label' => $first['label'], 'min' => '', 'max' => '', 'active' => true, 'used' => 1], $props['lists'][0]['rows'][0]);
            $this->assertSame(0, $props['lists'][0]['rows'][1]['used']);
            $this->assertSame('SD/sederajat', $props['lists'][1]['rows'][1]['label']);
            $this->assertSame('Wawancara', $props['breadcrumbs'][2]['label']);
        });
    }

    public function testOthersAreTurnedAway(): void
    {
        $this->get(self::URL)->assertRedirectTo(site_url('masuk'));
        $this->post(self::URL, ['list' => 'pekerjaan', 'rows' => []])->assertRedirectTo(site_url('masuk'));

        foreach (['panitia', 'pimpinan'] as $group) {
            $this->fresh();
            $user = $this->makeStaff($group);
            $user->activate();
            $user->addPermission('wawancara.view', 'wawancara.edit');
            $this->actingAs($user)->get(self::URL)->assertRedirectTo(site_url('admin/akses-ditolak'));
            $this->actingAs($user)->post(self::URL, ['list' => 'pekerjaan', 'rows' => []])->assertRedirectTo(site_url('admin/akses-ditolak'));
        }

        $this->assertNotSame([], self::stored('occupations'));
    }

    public function testAddRenameOrderSwitchOffAndDeleteAreSavedAndAudited(): void
    {
        $rows              = self::posted('education_levels');
        $last              = array_pop($rows);
        $rows[0]['label']  = 'Tidak/belum sekolah';
        $rows[1]['active'] = '0';
        $rows              = [...array_reverse(array_slice($rows, 0, 2)), ...array_slice($rows, 2)];
        $rows[]            = ['label' => 'Pesantren salafiyah', 'active' => '1'];

        $result = $this->actingAs($this->admin())->post(self::URL, ['list' => 'pendidikan', 'rows' => $rows]);
        $result->assertRedirectTo(site_url(self::URL));
        $result->assertSessionHas('message', 'Daftar pendidikan disimpan.');

        $stored = self::stored('education_levels');
        $this->assertSame(['SD/sederajat', 'Tidak/belum sekolah'], array_slice(array_column($stored, 'label'), 0, 2));
        $this->assertSame('0', (string) $stored[0]['is_active']);
        $this->assertSame('Pesantren salafiyah', end($stored)['label']);
        $this->assertSame(range(1, count($stored)), array_map('intval', array_column($stored, 'sort_order')));
        $this->assertNotContains($last['label'], array_column($stored, 'label'));
        $this->assertNotNull(db_connect()->table('education_levels')->where('id', $last['id'])->get()->getRow()->deleted_at, 'Deleted softly.');

        foreach (['created', 'updated', 'deleted'] as $event) {
            $this->seeInDatabase('audit_logs', ['event' => $event, 'subject_type' => 'education_levels']);
        }

        $this->fresh();
        $this->actingAs($this->admin())->post(self::URL, ['list' => 'pendidikan', 'rows' => self::posted('education_levels')])
            ->assertSessionHas('message', 'Tidak ada yang berubah.');
    }

    public function testARowInUseIsSwitchedOffNotDeleted(): void
    {
        $rows = self::posted('occupations');
        $this->useOccupation((int) $rows[0]['id']);

        $result = $this->actingAs($this->admin())->post(self::URL, ['list' => 'pekerjaan', 'rows' => array_slice($rows, 1)]);
        $result->assertRedirectTo(site_url(self::URL));
        $result->assertSessionHas('error', '"' . $rows[0]['label'] . '" sudah dipakai di 1 wawancara, jadi tidak bisa dihapus. Matikan saja.');
        $this->assertCount(count($rows), self::stored('occupations'));

        $rows[0]['active'] = '0';
        $this->fresh();
        $this->actingAs($this->admin())->post(self::URL, ['list' => 'pekerjaan', 'rows' => $rows])->assertSessionHas('message', 'Daftar pekerjaan disimpan.');
        $this->assertSame('0', (string) self::stored('occupations')[0]['is_active']);
    }

    public function testIncomeBandsKeepTheirAmounts(): void
    {
        $rows = [
            ['label' => 'Di bawah Rp1 juta', 'min' => '', 'max' => '999.999', 'active' => '1'],
            ['label' => 'Rp1–3 juta', 'min' => '1000000', 'max' => '3000000', 'active' => '1'],
        ];
        $result = $this->actingAs($this->admin())->post(self::URL, ['list' => 'penghasilan', 'rows' => $rows]);
        $result->assertSessionHas('message', 'Daftar rentang penghasilan disimpan.');

        $stored = self::stored('income_bands');
        $this->assertSame(['Di bawah Rp1 juta', 'Rp1–3 juta'], array_column($stored, 'label'));
        $this->assertNull($stored[0]['min_amount']);
        $this->assertSame('999999.00', $stored[0]['max_amount']);
        $this->assertSame('1000000.00', $stored[1]['min_amount']);
    }

    public function testListsAreChecked(): void
    {
        $result = $this->actingAs($this->admin())->post(self::URL, ['list' => 'penghasilan', 'rows' => [
            ['label' => '', 'active' => '1'],
            ['label' => 'Sama', 'min' => 'banyak', 'active' => '1'],
            ['label' => 'sama', 'min' => '5000000', 'max' => '1000000', 'active' => '1'],
            ['label' => str_repeat('x', 81), 'active' => '1'],
        ]]);
        $result->assertRedirectTo(site_url(self::URL));
        $result->assertSessionHas('list', 'penghasilan');
        $result->assertSessionHas('errors', [
            'rows.0.label' => 'Isi nama pilihan.',
            'rows.1.min'   => 'Tulis angka saja, misalnya 2500000.',
            'rows.2.label' => 'Nama pilihan ini sudah ada.',
            'rows.2.max'   => 'Batas bawah tidak boleh lebih besar dari batas atas.',
            'rows.3.label' => 'Nama pilihan paling banyak 80 huruf.',
        ]);

        $this->fresh();
        $this->actingAs($this->admin())->post(self::URL, ['list' => 'gaji', 'rows' => []])->assertSessionHas('error', 'Daftar tidak ditemukan.');

        $this->fresh();
        $this->actingAs($this->admin())->post(self::URL, ['list' => 'pendidikan', 'rows' => [['id' => '999999', 'label' => 'Asing', 'active' => '1']]])
            ->assertSessionHas('error', 'Ada pilihan yang tidak ditemukan. Muat ulang halaman lalu coba lagi.');
    }

    public function testDemoSeederGrantsTheInterviewToTheDemoAdminOnly(): void
    {
        $users = model(UserModel::class);

        foreach (['admin' => 'admin', 'panitia' => 'panitia'] as $username => $group) {
            $users->save(new User(['username' => $username, 'email' => $username . '@demo.test', 'password' => 'Demo-SPMB-2027']));
            $users->findById($users->getInsertID())->addGroup($group);
        }

        $seeder = new DemoInterviewSeeder(config('Database'));
        $seeder->run();
        $seeder->run(); // idempotent

        $admin   = $users->where('username', 'admin')->first();
        $panitia = $users->where('username', 'panitia')->first();
        $this->assertTrue($admin->can('wawancara.view'));
        $this->assertTrue($admin->can('wawancara.edit'));
        $this->assertFalse($panitia->can('wawancara.view'));
        $this->assertSame(2, db_connect()->table('auth_permissions_users')->where('user_id', $admin->id)->countAllResults());
    }
}
