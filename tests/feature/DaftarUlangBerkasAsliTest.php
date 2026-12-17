<?php

declare(strict_types=1);

use CodeIgniter\I18n\Time;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;
use Modules\Berkas\Models\DocumentTypeModel;
use Modules\Pendaftaran\Models\RegistrationModel;
use Modules\Pengumuman\Models\AdmissionResultModel;
use Modules\Pengumuman\Models\AnnouncementModel;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Pendaftaran\RegistrationFixtures;

/**
 * Paper originals of the workspace (Berkas Asli tab, overhaul stage 15, D-127, D-160): roles and guests on every
 * route, receive (starts the re-registration), return, clear with a reason, note, the administration status, the
 * rows shown on the tab with who and when, and refusals for unknown types and children who cannot re-register.
 *
 * @internal
 */
final class DaftarUlangBerkasAsliTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;
    use RegistrationFixtures;

    protected $namespace;
    protected $refresh = true;
    private int $slug  = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fresh();
        db_connect()->table('document_types')->update(['is_active' => 0]);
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

    private function staff(string $group): User
    {
        $user = $this->makeStaff($group);
        $user->activate();

        return $user;
    }

    /**
     * @return array<string, mixed>
     */
    private function eligible(string $outcome = 'diterima'): array
    {
        $reg = $this->makeRegistration();
        $this->slug++;
        $announcement = (int) model(AnnouncementModel::class, false)->insert([
            'academic_year_id' => $this->currentYearId(),
            'kind'             => 'result',
            'slug'             => 'hasil-ba-' . $this->slug,
            'title'            => 'Hasil',
            'body'             => 'Isi.',
            'status'           => 'published',
            'publish_at'       => Time::now()->subHours(1)->toDateTimeString(),
        ]);
        model(AdmissionResultModel::class, false)->insert([
            'registration_id' => $reg['id'],
            'announcement_id' => $announcement,
            'outcome'         => $outcome,
            'class_type_id'   => $this->regularClassId(),
            'status'          => 'published',
        ]);

        return $reg;
    }

    private function type(string $name, bool $required = true, int $active = 1): int
    {
        return (int) model(DocumentTypeModel::class, false)->insert([
            'code'        => 'ba_' . bin2hex(random_bytes(3)), 'kind' => 'paper', 'name' => $name, 'is_required' => $required ? 1 : 0,
            'max_size_kb' => 1024, 'extensions' => 'pdf', 'sort_order' => 1, 'is_active' => $active,
        ]);
    }

    private function administration(int $id): string
    {
        return (string) model(RegistrationModel::class, false)->find($id)['administration_status'];
    }

    public function testRolesAndGuests(): void
    {
        $id     = (int) $this->eligible()['id'];
        $type   = $this->type('Akta Kelahiran');
        $denied = [$this->staff('petugas_tes'), $this->staff('bendahara'), $this->staff('pimpinan')];

        foreach (['terima', 'kembalikan', 'batalkan', 'catatan'] as $action) {
            $url = "admin/daftar-ulang/{$id}/berkas/{$type}/{$action}";
            $this->fresh();
            $this->post($url)->assertRedirectTo(site_url('masuk'));

            foreach ($denied as $user) {
                $this->actingAs($user)->post($url)->assertRedirectTo(site_url('admin/akses-ditolak'));
            }
        }

        $this->dontSeeInDatabase('reregistration_documents', ['registration_id' => $id]);
    }

    public function testReceiveReturnNoteAndClear(): void
    {
        $id      = (int) $this->eligible()['id'];
        $akta    = $this->type('Akta Kelahiran');
        $piagam  = $this->type('Piagam', false);
        $panitia = $this->staff('panitia');
        $base    = "admin/daftar-ulang/{$id}/berkas";

        $result = $this->actingAs($panitia)->post("{$base}/{$piagam}/terima");
        $result->assertRedirectTo(site_url("admin/daftar-ulang/{$id}"));
        $result->assertSessionHas('message', 'Berkas asli dicatat sudah diterima.');
        $this->assertSame('belum_lengkap', $this->administration($id));
        $this->seeInDatabase('reregistrations', ['registration_id' => $id, 'status' => 'dalam_proses', 'started_by' => $panitia->id]);

        $this->actingAs($panitia)->post("{$base}/{$akta}/kembalikan")->assertSessionHas('error', 'Berkas asli Akta Kelahiran belum diterima, jadi belum bisa dikembalikan.');
        $this->actingAs($panitia)->post("{$base}/{$akta}/terima")->assertSessionHas('message');
        $this->assertSame('lengkap', $this->administration($id));
        $this->actingAs($panitia)->post("{$base}/{$akta}/terima")->assertSessionHas('error', 'Berkas asli Akta Kelahiran sudah tercatat diterima.');
        $this->actingAs($panitia)->post("{$base}/{$akta}/kembalikan")->assertSessionHas('message', 'Berkas asli dicatat sudah dikembalikan.');

        $this->actingAs($panitia)->post("{$base}/{$akta}/catatan", ['note' => str_repeat('a', 256)])->assertSessionHas('errors', ['note' => 'Catatan paling banyak 255 huruf.']);
        $this->actingAs($panitia)->post("{$base}/{$akta}/catatan", ['note' => 'Asli ditunjukkan, fotokopi disimpan'])->assertSessionHas('message', 'Catatan berkas disimpan.');
        $this->actingAs($panitia)->post("{$base}/{$akta}/catatan", ['note' => 'Asli ditunjukkan, fotokopi disimpan'])->assertSessionHas('message', 'Tidak ada yang berubah.');

        $this->assertInertia($this->actingAs($panitia)->get("admin/daftar-ulang/{$id}"), 'DaftarUlang/Workspace', function (array $props) use ($akta, $piagam): void {
            $rows = array_column($props['originals'], null, 'typeId');
            $this->assertSame([$akta, $piagam], array_keys($rows));
            $this->assertSame('Petugas panitia', $rows[$akta]['received']['by']);
            $this->assertSame('Petugas panitia', $rows[$akta]['returned']['by']);
            $this->assertStringEndsWith('WIB', $rows[$akta]['received']['at']);
            $this->assertSame('Asli ditunjukkan, fotokopi disimpan', $rows[$akta]['note']);
            $this->assertTrue($rows[$akta]['paper']);
            $this->assertFalse($rows[$piagam]['required']);
            $this->assertNull($rows[$piagam]['returned']);
            $this->assertSame([['administration', 'lengkap']], array_values(array_map(
                static fn (array $s): array => [$s['group'], $s['status']],
                array_filter($props['statuses'], static fn (array $s): bool => $s['group'] === 'administration'),
            )));
        });

        $this->actingAs($panitia)->post("{$base}/{$akta}/batalkan", ['reason' => 'ok'])->assertSessionHas('errors', ['reason' => 'Tulis alasan, paling sedikit 5 huruf.']);
        $this->actingAs($panitia)->post("{$base}/{$akta}/batalkan", ['reason' => 'Salah klik berkas'])->assertSessionHas('message', 'Catatan berkas asli dibatalkan.');
        $this->assertSame('belum_lengkap', $this->administration($id));
        $this->dontSeeInDatabase('reregistration_documents', ['registration_id' => $id, 'document_type_id' => $akta]);
        $this->seeInDatabase('audit_logs', ['event' => 'reregistration_document_cleared', 'description' => 'Akta Kelahiran: Salah klik berkas', 'user_id' => $panitia->id]);
        $this->seeInDatabase('audit_logs', ['event' => 'reregistration_document_received', 'subject_type' => 'reregistration_documents']);
        $this->seeInDatabase('audit_logs', ['event' => 'reregistration_document_returned', 'subject_type' => 'reregistration_documents']);
    }

    public function testUnknownTypesAndChildrenWhoCannotReRegisterAreRefused(): void
    {
        $id       = (int) $this->eligible()['id'];
        $inactive = $this->type('Lama', true, 0);
        $panitia  = $this->staff('panitia');

        $this->actingAs($panitia)->post("admin/daftar-ulang/{$id}/berkas/{$inactive}/terima")->assertSessionHas('error', 'Jenis berkas ini tidak ditemukan atau sudah tidak dipakai.');
        $this->actingAs($panitia)->post("admin/daftar-ulang/{$id}/berkas/999999/terima")->assertSessionHas('error');

        $reserve = (int) $this->eligible('cadangan')['id'];
        $type    = $this->type('Akta Kelahiran');
        $this->actingAs($panitia)->post("admin/daftar-ulang/{$reserve}/berkas/{$type}/terima")->assertSessionHas('error', 'Anak ini belum bisa daftar ulang. Hasil seleksi: Cadangan. Hanya murid yang diterima yang bisa daftar ulang.');
        $this->dontSeeInDatabase('reregistration_documents', ['registration_id' => $reserve]);
        $this->dontSeeInDatabase('reregistrations', ['registration_id' => $reserve]);
    }
}
