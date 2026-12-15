<?php

declare(strict_types=1);

use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;
use Modules\Pengumuman\Models\AdmissionResultModel;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Pendaftaran\RegistrationFixtures;

/**
 * Pengaturan → Hasil Seleksi (overhaul stage 13, D-156): the outcome list with how many results use each code,
 * renaming and adding outcomes, which ones need a class, the note under every result, and that a code in use
 * cannot be removed.
 *
 * @internal
 */
final class HasilSeleksiPengaturanTest extends CIUnitTestCase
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
        $this->fresh();
    }

    protected function tearDown(): void
    {
        foreach (['outcomes', 'placedOutcomes', 'resultNote'] as $key) {
            setting()->forget('Pengumuman.' . $key);
        }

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
     * The default outcomes as the form posts them, with changes.
     *
     * @param array<int, array<string, string>> $changes
     *
     * @return list<array<string, string>>
     */
    private static function rows(array $changes = []): array
    {
        $rows = [
            ['code' => 'diterima', 'label' => 'Diterima', 'placed' => '1'],
            ['code' => 'cadangan', 'label' => 'Cadangan', 'placed' => '0'],
            ['code' => 'tidak_diterima', 'label' => 'Belum diterima', 'placed' => '0'],
        ];

        foreach ($changes as $n => $change) {
            $rows[$n] = $change + ($rows[$n] ?? []);
        }

        return array_values($rows);
    }

    public function testPageShowsOutcomesWithUsage(): void
    {
        model(AdmissionResultModel::class, false)->insert(['registration_id' => $this->makeRegistration()['id'], 'outcome' => 'cadangan', 'status' => 'draft']);

        $this->assertInertia($this->actingAs($this->admin())->get('admin/pengaturan/hasil-seleksi'), 'Pengumuman/PengaturanHasil', function (array $props): void {
            $this->assertSame([
                ['code' => 'diterima', 'label' => 'Diterima', 'placed' => true, 'used' => 0],
                ['code' => 'cadangan', 'label' => 'Cadangan', 'placed' => false, 'used' => 1],
                ['code' => 'tidak_diterima', 'label' => 'Belum diterima', 'placed' => false, 'used' => 0],
            ], $props['outcomes']);
            $this->assertSame('Simpan halaman ini. Informasi daftar ulang akan diumumkan oleh panitia.', $props['resultNote']);
            $this->assertSame('Hasil Seleksi', $props['breadcrumbs'][2]['label']);
        });
    }

    public function testRenameAddPlacedAndNoteAreSavedAndAudited(): void
    {
        $rows   = self::rows([2 => ['label' => 'Tidak diterima'], 3 => ['code' => 'diterima_bersyarat', 'label' => 'Diterima bersyarat', 'placed' => '1']]);
        $result = $this->actingAs($this->admin())->post('admin/pengaturan/hasil-seleksi', ['outcomes' => $rows, 'resultNote' => ' Daftar ulang 1–5 April. ']);

        $result->assertRedirectTo(site_url('admin/pengaturan/hasil-seleksi'));
        $result->assertSessionHas('message', 'Pengaturan hasil seleksi disimpan.');
        $this->assertSame(['diterima' => 'Diterima', 'cadangan' => 'Cadangan', 'tidak_diterima' => 'Tidak diterima', 'diterima_bersyarat' => 'Diterima bersyarat'], setting('Pengumuman.outcomes'));
        $this->assertSame(['diterima', 'diterima_bersyarat'], setting('Pengumuman.placedOutcomes'));
        $this->assertSame('Daftar ulang 1–5 April.', setting('Pengumuman.resultNote'));
        $this->assertSame('Tidak diterima', AdmissionResultModel::outcomeLabel('tidak_diterima'));
        $this->seeInDatabase('audit_logs', ['event' => 'settings_updated', 'subject_type' => 'settings', 'subject_id' => 'Pengumuman']);

        $this->actingAs($this->admin())->post('admin/pengaturan/hasil-seleksi', ['outcomes' => $rows, 'resultNote' => 'Daftar ulang 1–5 April.'])
            ->assertSessionHas('message', 'Tidak ada yang berubah.');
        $this->assertSame(1, db_connect()->table('audit_logs')->where('event', 'settings_updated')->countAllResults());
    }

    public function testACodeInUseCannotBeRemovedButAnUnusedOneCan(): void
    {
        model(AdmissionResultModel::class, false)->insert(['registration_id' => $this->makeRegistration()['id'], 'outcome' => 'cadangan', 'status' => 'draft']);
        $admin = $this->admin();

        $this->actingAs($admin)->post('admin/pengaturan/hasil-seleksi', ['outcomes' => [self::rows()[0], self::rows()[2]], 'resultNote' => ''])
            ->assertSessionHas('errors', ['outcomes' => 'Pilihan "Cadangan" tidak bisa dihapus karena dipakai 1 hasil seleksi.']);
        $this->assertArrayHasKey('cadangan', setting('Pengumuman.outcomes'));

        $this->actingAs($admin)->post('admin/pengaturan/hasil-seleksi', ['outcomes' => [self::rows()[0], self::rows()[1]], 'resultNote' => ''])
            ->assertSessionHas('message');
        $this->assertSame(['diterima' => 'Diterima', 'cadangan' => 'Cadangan'], setting('Pengumuman.outcomes'));
        $this->assertSame('', setting('Pengumuman.resultNote'));
    }

    public function testInvalidInputIsRefused(): void
    {
        $admin = $this->admin();
        $cases = [
            [['outcomes' => [], 'resultNote' => ''], 'outcomes', 'Isi minimal satu pilihan hasil.'],
            [['outcomes' => self::rows([3 => ['code' => 'Lulus Ya', 'label' => 'Lulus']]), 'resultNote' => ''], 'outcomes.3.code', null],
            [['outcomes' => self::rows([3 => ['code' => 'cadangan', 'label' => 'Lagi']]), 'resultNote' => ''], 'outcomes.3.code', 'Kode ini sudah dipakai pilihan lain.'],
            [['outcomes' => self::rows([1 => ['label' => '']]), 'resultNote' => ''], 'outcomes.1.label', 'Isi nama hasil.'],
            [['outcomes' => self::rows(), 'resultNote' => str_repeat('a', 301)], 'resultNote', 'Catatan paling banyak 300 huruf.'],
        ];

        foreach ($cases as [$input, $field, $message]) {
            $result = $this->actingAs($admin)->post('admin/pengaturan/hasil-seleksi', $input);
            $errors = session('errors');
            $this->assertIsArray($errors);
            $this->assertArrayHasKey($field, $errors, $field);

            if ($message !== null) {
                $this->assertSame($message, $errors[$field]);
            }
            $result->assertRedirectTo(site_url('admin/pengaturan/hasil-seleksi'));
        }

        $this->assertSame(['diterima' => 'Diterima', 'cadangan' => 'Cadangan', 'tidak_diterima' => 'Belum diterima'], setting('Pengumuman.outcomes'));
    }
}
