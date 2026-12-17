<?php

declare(strict_types=1);

use CodeIgniter\I18n\Time;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;
use Modules\DaftarUlang\Libraries\WorkspaceTabs;
use Modules\DaftarUlang\Models\IncomeBandModel;
use Modules\DaftarUlang\Models\InterviewGuardianModel;
use Modules\DaftarUlang\Models\InterviewModel;
use Modules\DaftarUlang\Models\OccupationModel;
use Modules\Pendaftaran\Models\GuardianModel;
use Modules\Pengumuman\Models\AdmissionResultModel;
use Modules\Pengumuman\Models\AnnouncementModel;
use Tests\Support\Database\FastDatabase;
use Tests\Support\Pendaftaran\RegistrationFixtures;

/**
 * The parent/guardian interview of the re-registration workspace (overhaul stage 15, D-126, D-161): the per-user
 * permission (no role has it, Super Admin included), draft → resume → finish → reopen, the exception with
 * daftar-ulang.setujui, the income rule (an amount or a band, never both), validation, eligibility, and that income
 * never reaches the audit log, the registration history or the workspace props of a user without the permission.
 *
 * @internal
 */
final class DaftarUlangWawancaraTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use RegistrationFixtures;

    private const AMOUNT     = '7345678';
    private const OCCUPATION = 'Pengrajin Bordir Rahasia';
    private const BAND       = 'Rentang Rahasia 5–10 juta';

    protected $namespace;
    protected $refresh = true;

    /**
     * @var array<string, mixed>
     */
    private array $registration;

    private int $father;
    private int $mother;
    private int $occupationId;
    private int $bandId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fresh();

        $this->registration = $this->eligibleRegistration();
        $guardians          = model(GuardianModel::class, false);
        $this->father       = (int) $guardians->insert(['student_id' => $this->registration['student_id'], 'relation' => 'father', 'name' => 'Budi Santoso']);
        $this->mother       = (int) $guardians->insert(['student_id' => $this->registration['student_id'], 'relation' => 'mother', 'name' => 'Siti Aminah', 'is_alive' => 0]);
        $this->occupationId = (int) model(OccupationModel::class, false)->insert(['label' => self::OCCUPATION, 'sort_order' => 99, 'is_active' => 1]);
        $this->bandId       = (int) model(IncomeBandModel::class, false)->insert(['label' => self::BAND, 'min_amount' => '5000000.00', 'max_amount' => '10000000.00', 'sort_order' => 99, 'is_active' => 1]);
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

    /**
     * A registration whose "diterima" result is on a visible result announcement (Libraries\Eligibility).
     *
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    private function eligibleRegistration(array $overrides = []): array
    {
        $registration   = $this->makeRegistration($overrides);
        $announcementId = (int) model(AnnouncementModel::class, false)->insert([
            'academic_year_id' => $this->currentYearId(),
            'kind'             => AnnouncementModel::RESULT,
            'slug'             => 'hasil-' . bin2hex(random_bytes(4)),
            'title'            => 'Hasil Seleksi',
            'body'             => 'Isi pengumuman.',
            'status'           => AnnouncementModel::PUBLISHED,
            'publish_at'       => Time::now()->subHours(2)->toDateTimeString(),
        ]);
        model(AdmissionResultModel::class, false)->insert([
            'registration_id' => $registration['id'],
            'outcome'         => 'diterima',
            'class_type_id'   => $this->regularClassId(),
            'status'          => AdmissionResultModel::PUBLISHED,
            'announcement_id' => $announcementId,
        ]);

        return $registration;
    }

    /**
     * @param list<string> $permissions per-user grants
     */
    private function staff(string $group, array $permissions = []): User
    {
        $user = $this->makeStaff($group);
        $user->activate();

        if ($permissions !== []) {
            $user->addPermission(...$permissions);
        }

        return $user;
    }

    private function interviewer(string $group = 'admin'): User
    {
        return $this->staff($group, ['wawancara.view', 'wawancara.edit']);
    }

    private function url(string $suffix = ''): string
    {
        return 'admin/daftar-ulang/' . $this->registration['id'] . '/wawancara' . $suffix;
    }

    private function workspace(): string
    {
        return site_url('admin/daftar-ulang/' . $this->registration['id']);
    }

    /**
     * A complete answer set: the father with a known amount, the mother (deceased) not applicable.
     *
     * @param array<string, string> $father
     *
     * @return array<string, mixed>
     */
    private function answers(array $father = [], string $notes = 'Orang tua hadir lengkap.'): array
    {
        return [
            'guardians' => [
                $this->father => $father + [
                    'occupation'         => (string) $this->occupationId,
                    'education_level_id' => '4',
                    'income_status'      => 'known',
                    'income_mode'        => 'amount',
                    'income_amount'      => self::AMOUNT,
                    'income_band_id'     => '',
                    'dependants'         => '3',
                ],
                $this->mother => ['income_status' => 'not_applicable'],
            ],
            'notes' => $notes,
        ];
    }

    private function interviewStatus(): string
    {
        return (string) db_connect()->table('registrations')->select('interview_status')->where('id', $this->registration['id'])->get()->getRow()->interview_status;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function answer(int $guardianId): ?array
    {
        return model(InterviewGuardianModel::class, false)->where('guardian_id', $guardianId)->first();
    }

    public function testInterviewRoutesNeedThePerUserPermission(): void
    {
        foreach (['', '/selesai', '/buka'] as $suffix) {
            $this->fresh();
            $this->post($this->url($suffix), $this->answers())->assertRedirectTo(site_url('masuk'));

            foreach (['admin', 'superadmin', 'panitia', 'pimpinan'] as $group) {
                $this->fresh();
                $result = $this->actingAs($this->staff($group))->post($this->url($suffix), $this->answers());
                $result->assertRedirectTo(site_url('admin/akses-ditolak'));
            }

            // wawancara.view alone does not write.
            $this->fresh();
            $result = $this->actingAs($this->staff('admin', ['wawancara.view']))->post($this->url($suffix), $this->answers());
            $result->assertRedirectTo(site_url('admin/akses-ditolak'));
        }

        $this->assertNull(model(InterviewModel::class, false)->forRegistration((int) $this->registration['id']));
        $this->assertSame('belum', $this->interviewStatus());

        foreach (['admin', 'superadmin', 'panitia'] as $group) {
            $this->fresh();
            $this->actingAs($this->interviewer($group))->post($this->url(), $this->answers())->assertRedirectTo($this->workspace());
        }

        $this->assertSame('dalam_proses', $this->interviewStatus());
        $this->fresh();
        $this->actingAs($this->interviewer())->post('admin/daftar-ulang/999999/wawancara', $this->answers())->assertStatus(404);
    }

    public function testExceptionNeedsTheApprovalPermissionNotTheInterviewOne(): void
    {
        $url = $this->url('/pengecualian');

        $this->post($url, ['reason' => 'Orang tua bekerja di luar kota.'])->assertRedirectTo(site_url('masuk'));

        foreach (['panitia', 'pimpinan'] as $group) {
            $this->fresh();
            $result = $this->actingAs($this->interviewer($group))->post($url, ['reason' => 'Orang tua bekerja di luar kota.']);
            $result->assertRedirectTo(site_url('admin/akses-ditolak'));
        }

        $this->assertSame('belum', $this->interviewStatus());

        $this->fresh();
        $result = $this->actingAs($this->staff('admin'))->post($url, ['reason' => 'Oke']);
        $result->assertRedirectTo($this->workspace());
        $result->assertSessionHas('error', 'Tulis alasannya, paling sedikit 5 huruf.');
        $this->assertSame('belum', $this->interviewStatus());

        $this->fresh();
        $result = $this->actingAs($this->staff('superadmin'))->post($url, ['reason' => 'Orang tua bekerja di luar kota.']);
        $result->assertRedirectTo($this->workspace());
        $result->assertSessionHas('message', 'Pengecualian wawancara disetujui.');

        $this->assertSame('pengecualian_disetujui', $this->interviewStatus());
        $interview = model(InterviewModel::class, false)->forRegistration((int) $this->registration['id']);
        $this->assertSame('pengecualian_disetujui', $interview['status']);
        $this->assertSame('Orang tua bekerja di luar kota.', $interview['exception_reason']);
        $this->seeInDatabase('audit_logs', ['event' => 'interview_exception', 'subject_type' => 'interviews', 'subject_id' => (string) $interview['id']]);
        $this->seeInDatabase('registration_history', ['registration_id' => $this->registration['id'], 'area' => 'interview_status', 'to_value' => 'pengecualian_disetujui', 'reason' => 'Orang tua bekerja di luar kota.']);

        $this->fresh();
        $result = $this->actingAs($this->staff('admin'))->post($url, ['reason' => 'Sekali lagi saja.']);
        $result->assertSessionHas('error', 'Wawancara ini sudah dikecualikan.');

        // The interview can still be done afterwards: a draft keeps the exception, finishing replaces it.
        $this->fresh();
        $this->actingAs($this->interviewer())->post($this->url(), $this->answers())->assertSessionHas('message', 'Draf wawancara disimpan.');
        $this->assertSame('pengecualian_disetujui', $this->interviewStatus());
        $this->fresh();
        $this->actingAs($this->interviewer())->post($this->url('/selesai'), $this->answers())->assertSessionHas('message', 'Wawancara selesai dan jawabannya disimpan.');
        $this->assertSame('selesai', $this->interviewStatus());

        $this->fresh();
        $result = $this->actingAs($this->staff('admin'))->post($url, ['reason' => 'Terlambat dikecualikan.']);
        $result->assertSessionHas('error', 'Wawancara sudah selesai, jadi tidak perlu pengecualian.');
    }

    public function testDraftResumeFinishAndReopen(): void
    {
        $user = $this->interviewer();

        // Draft with only part of the answers.
        $draft  = ['guardians' => [$this->father => ['occupation' => (string) $this->occupationId, 'dependants' => '2']], 'notes' => 'Ayah datang sendiri.'];
        $result = $this->actingAs($user)->post($this->url(), $draft);
        $result->assertRedirectTo($this->workspace());
        $result->assertSessionHas('message', 'Draf wawancara disimpan.');

        $interview = model(InterviewModel::class, false)->forRegistration((int) $this->registration['id']);
        $this->assertSame('dalam_proses', $interview['status']);
        $this->assertSame('dalam_proses', $this->interviewStatus());
        $this->assertNotNull($interview['started_at']);
        $this->assertNull($interview['finished_at']);
        $this->assertSame((int) $user->id, (int) $interview['interviewer_id']);
        $this->assertSame('Ayah datang sendiri.', $interview['notes']);
        $this->assertSame((string) $this->occupationId, (string) $this->answer($this->father)['occupation_id']);
        $this->assertNull($this->answer($this->mother), 'A guardian with nothing filled in gets no row.');

        // Resume: the tab gets the saved answers back.
        $tabs = WorkspaceTabs::forWorkspace($this->registration, $user);
        $tab  = array_values(array_filter($tabs['tabs'], static fn (array $t): bool => $t['key'] === 'wawancara'))[0];
        $this->assertSame('dalam_proses', $tab['props']['status']);
        $this->assertTrue($tab['props']['editable']);
        $this->assertSame([$this->father, $this->mother], array_column($tab['props']['guardians'], 'id'));
        $this->assertSame((string) $this->occupationId, $tab['props']['guardians'][0]['answers']['occupation']);
        $this->assertSame('2', $tab['props']['guardians'][0]['answers']['dependants']);
        $this->assertSame('not_applicable', $tab['props']['guardians'][1]['answers']['incomeStatus'], 'A guardian who has died starts as "not applicable".');
        $this->assertSame('Ayah datang sendiri.', $tab['props']['interview']['notes']);
        $this->assertSame('Petugas admin', $tab['props']['interview']['interviewer']);

        // Saving the same again changes nothing.
        $this->fresh();
        $this->actingAs($user)->post($this->url(), $draft)->assertSessionHas('message', 'Tidak ada jawaban yang berubah.');
        $this->assertSame(1, db_connect()->table('audit_logs')->where('event', 'interview_saved')->countAllResults());

        // Finishing checks every guardian's income status.
        $this->fresh();
        $result = $this->actingAs($user)->post($this->url('/selesai'), $draft);
        $result->assertSessionHas('errors', [
            "guardians.{$this->father}.income_status" => 'Pilih keadaan penghasilan.',
            "guardians.{$this->mother}.income_status" => 'Pilih keadaan penghasilan.',
        ]);
        $this->assertSame('dalam_proses', $this->interviewStatus());

        $this->fresh();
        $result = $this->actingAs($user)->post($this->url('/selesai'), $this->answers(['income_amount' => '', 'income_mode' => '']));
        $result->assertSessionHas('errors', ["guardians.{$this->father}.income_amount" => 'Isi penghasilan per bulan atau pilih rentangnya.']);

        $this->fresh();
        $result = $this->actingAs($user)->post($this->url('/selesai'), $this->answers());
        $result->assertRedirectTo($this->workspace());
        $result->assertSessionHas('message', 'Wawancara selesai dan jawabannya disimpan.');

        $interview = model(InterviewModel::class, false)->forRegistration((int) $this->registration['id']);
        $this->assertSame('selesai', $interview['status']);
        $this->assertSame('selesai', $this->interviewStatus());
        $this->assertNotNull($interview['finished_at']);
        $this->assertSame('known', $this->answer($this->father)['income_status']);
        $this->assertSame(self::AMOUNT . '.00', $this->answer($this->father)['income_amount']);
        $this->assertSame('not_applicable', $this->answer($this->mother)['income_status']);
        $this->seeInDatabase('audit_logs', ['event' => 'interview_finished', 'subject_type' => 'interviews']);

        // A finished interview is locked until reopened.
        $this->fresh();
        $this->actingAs($user)->post($this->url(), $draft)->assertSessionHas('error', 'Wawancara sudah selesai. Buka lagi dulu jika jawabannya perlu diubah.');
        $this->assertSame(self::AMOUNT . '.00', $this->answer($this->father)['income_amount']);

        $this->fresh();
        $this->actingAs($user)->post($this->url('/buka'), ['reason' => 'abc'])->assertSessionHas('error', 'Tulis alasannya, paling sedikit 5 huruf.');
        $this->assertSame('selesai', $this->interviewStatus());

        $this->fresh();
        $result = $this->actingAs($user)->post($this->url('/buka'), ['reason' => 'Ibu ternyata masih bekerja.']);
        $result->assertRedirectTo($this->workspace());
        $result->assertSessionHas('message', 'Wawancara dibuka lagi. Jawabannya sekarang bisa diubah.');
        $this->assertSame('dalam_proses', $this->interviewStatus());
        $this->assertNull(model(InterviewModel::class, false)->forRegistration((int) $this->registration['id'])['finished_at']);
        $this->seeInDatabase('audit_logs', ['event' => 'interview_reopened']);
        $this->seeInDatabase('registration_history', ['registration_id' => $this->registration['id'], 'area' => 'interview_status', 'from_value' => 'selesai', 'to_value' => 'dalam_proses', 'reason' => 'Ibu ternyata masih bekerja.']);

        $this->fresh();
        $this->actingAs($user)->post($this->url('/buka'), ['reason' => 'Sekali lagi dibuka.'])->assertSessionHas('error', 'Wawancara belum selesai, jadi tidak perlu dibuka lagi.');
    }

    public function testIncomeIsAnAmountOrABandNeverBoth(): void
    {
        $user = $this->interviewer();

        // The mode decides: the other kind is cleared, not stored.
        $this->actingAs($user)->post($this->url(), $this->answers(['income_mode' => 'amount', 'income_band_id' => (string) $this->bandId]));
        $this->assertSame(self::AMOUNT . '.00', $this->answer($this->father)['income_amount']);
        $this->assertNull($this->answer($this->father)['income_band_id']);

        $this->fresh();
        $this->actingAs($user)->post($this->url(), $this->answers(['income_mode' => 'band', 'income_band_id' => (string) $this->bandId]));
        $this->assertNull($this->answer($this->father)['income_amount']);
        $this->assertSame($this->bandId, (int) $this->answer($this->father)['income_band_id']);

        // Both without a mode is refused and nothing changes.
        $this->fresh();
        $result = $this->actingAs($user)->post($this->url(), $this->answers(['income_mode' => '', 'income_band_id' => (string) $this->bandId]));
        $result->assertSessionHas('errors', ["guardians.{$this->father}.income_amount" => 'Isi salah satu saja: jumlah per bulan atau rentang.']);
        $this->assertNull($this->answer($this->father)['income_amount']);
        $this->assertSame($this->bandId, (int) $this->answer($this->father)['income_band_id']);

        // A status other than "known" keeps neither.
        $this->fresh();
        $this->actingAs($user)->post($this->url(), $this->answers(['income_status' => 'no_income', 'income_band_id' => (string) $this->bandId]));
        $this->assertSame('no_income', $this->answer($this->father)['income_status']);
        $this->assertNull($this->answer($this->father)['income_amount']);
        $this->assertNull($this->answer($this->father)['income_band_id']);

        // "Rp 2.500.000" is read as whole Rupiah.
        $this->fresh();
        $this->actingAs($user)->post($this->url(), $this->answers(['income_amount' => 'Rp 2.500.000']));
        $this->assertSame('2500000.00', $this->answer($this->father)['income_amount']);
    }

    public function testAnswersAreChecked(): void
    {
        model(OccupationModel::class, false)->update($this->occupationId, ['is_active' => 0]);
        $hidden = (int) model(IncomeBandModel::class, false)->insert(['label' => 'Rentang mati', 'sort_order' => 100, 'is_active' => 0]);

        $result = $this->actingAs($this->interviewer())->post($this->url(), $this->answers([
            'occupation'     => (string) $this->occupationId,
            'income_mode'    => 'band',
            'income_band_id' => (string) $hidden,
            'dependants'     => '31',
        ], str_repeat('a', 2001)));
        $result->assertRedirectTo($this->workspace());
        $result->assertSessionHas('errors', [
            "guardians.{$this->father}.occupation"     => 'Pilih pekerjaan dari daftar.',
            "guardians.{$this->father}.income_band_id" => 'Pilih rentang penghasilan dari daftar.',
            "guardians.{$this->father}.dependants"     => 'Jumlah tanggungan harus angka 0 sampai 30.',
            'notes'                                    => 'Catatan paling banyak 2000 huruf.',
        ]);

        $this->fresh();
        $this->actingAs($this->interviewer())->post($this->url('/selesai'), $this->answers([
            'occupation'       => 'lainnya',
            'occupation_other' => '',
            'income_amount'    => 'dua juta',
        ]))->assertSessionHas('errors', [
            "guardians.{$this->father}.occupation_other" => 'Tulis pekerjaannya.',
            "guardians.{$this->father}.income_amount"    => 'Tulis penghasilan dengan angka saja, misalnya 2500000.',
        ]);

        $this->assertNull(model(InterviewModel::class, false)->forRegistration((int) $this->registration['id']));

        // An answer that was saved keeps its (now switched-off) choice.
        model(OccupationModel::class, false)->update($this->occupationId, ['is_active' => 1]);
        $this->fresh();
        $this->actingAs($this->interviewer())->post($this->url(), $this->answers());
        model(OccupationModel::class, false)->update($this->occupationId, ['is_active' => 0]);
        $this->fresh();
        $this->actingAs($this->interviewer())->post($this->url(), $this->answers(['dependants' => '4']))->assertSessionHas('message', 'Draf wawancara disimpan.');
        $this->assertSame(4, (int) $this->answer($this->father)['dependants']);

        $this->fresh();
        $this->actingAs($this->interviewer())->post($this->url(), $this->answers(['occupation' => 'lainnya', 'occupation_other' => 'Petani tambak']));
        $this->assertNull($this->answer($this->father)['occupation_id']);
        $this->assertSame('Petani tambak', $this->answer($this->father)['occupation_other']);
    }

    public function testOnlyEligibleRegistrationsAreInterviewed(): void
    {
        $other = $this->makeRegistration();
        model(GuardianModel::class, false)->insert(['student_id' => $other['student_id'], 'relation' => 'father', 'name' => 'Ayah Lain']);

        $result = $this->actingAs($this->interviewer())->post('admin/daftar-ulang/' . $other['id'] . '/wawancara', ['guardians' => [], 'notes' => 'x']);
        $result->assertRedirectTo(site_url('admin/daftar-ulang/' . $other['id']));
        $result->assertSessionHas('error', 'Murid ini belum bisa daftar ulang, jadi wawancaranya belum bisa diisi.');

        $this->fresh();
        $result = $this->actingAs($this->staff('admin'))->post('admin/daftar-ulang/' . $other['id'] . '/wawancara/pengecualian', ['reason' => 'Alasan cukup panjang.']);
        $result->assertSessionHas('error', 'Murid ini belum bisa daftar ulang, jadi wawancaranya belum bisa diisi.');

        $this->assertSame(0, model(InterviewModel::class, false)->countAllResults());
    }

    public function testAuditAndHistoryNeverCarryIncomeOrOccupation(): void
    {
        $user = $this->interviewer();
        $this->actingAs($user)->post($this->url(), $this->answers());
        $this->fresh();
        $this->actingAs($user)->post($this->url(), $this->answers(['income_mode' => 'band', 'income_band_id' => (string) $this->bandId]));
        $this->fresh();
        $this->actingAs($user)->post($this->url('/selesai'), $this->answers(['income_amount' => '9100200']));
        $this->fresh();
        $this->actingAs($user)->post($this->url('/buka'), ['reason' => 'Perlu dicek ulang.']);

        $saved = db_connect()->table('audit_logs')->where('event', 'interview_saved')->orderBy('id')->get()->getResultArray();
        $this->assertCount(2, $saved);
        $this->assertEqualsCanonicalizing(['status' => 'dalam_proses', 'occupation_id' => 'diubah', 'education_level_id' => 'diubah', 'income' => 'diubah', 'dependants' => 'diubah', 'notes' => 'diubah'], json_decode((string) $saved[0]['new_values'], true));
        $this->assertEqualsCanonicalizing(['status' => 'dalam_proses', 'income' => 'diubah'], json_decode((string) $saved[1]['new_values'], true));

        $everything = json_encode([
            db_connect()->table('audit_logs')->whereNotIn('subject_type', ['occupations', 'income_bands'])->get()->getResultArray(),
            db_connect()->table('registration_history')->get()->getResultArray(),
        ], JSON_UNESCAPED_UNICODE);

        foreach ([self::AMOUNT, '7.345.678', '9100200', self::BAND, self::OCCUPATION, 'income_amount', 'income_band_id', 'income_status'] as $secret) {
            $this->assertStringNotContainsString($secret, (string) $everything, $secret);
        }
    }

    public function testWorkspacePropsWithoutThePermissionCarryNoAnswers(): void
    {
        $this->actingAs($this->interviewer())->post($this->url(), $this->answers());
        $registration = db_connect()->table('registrations')->where('id', $this->registration['id'])->get()->getRowArray();

        foreach (['admin', 'superadmin', 'panitia', 'pimpinan'] as $group) {
            $workspace = WorkspaceTabs::forWorkspace($registration, $this->staff($group));
            $this->assertNotContains('wawancara', array_column($workspace['tabs'], 'key'), $group);
            $this->assertContains(['label' => 'Wawancara', 'group' => 'interview', 'status' => 'dalam_proses'], $workspace['statuses']);

            $json = (string) json_encode($workspace, JSON_UNESCAPED_UNICODE);

            foreach ([self::AMOUNT, self::OCCUPATION, self::BAND, 'Orang tua hadir lengkap', 'income'] as $secret) {
                $this->assertStringNotContainsString($secret, $json, $group . ': ' . $secret);
            }
        }

        // wawancara.view reads, read-only.
        $viewer = WorkspaceTabs::forWorkspace($registration, $this->staff('panitia', ['wawancara.view']));
        $tab    = array_values(array_filter($viewer['tabs'], static fn (array $t): bool => $t['key'] === 'wawancara'))[0];
        $this->assertTrue($tab['props']['readOnly']);
        $this->assertFalse($tab['props']['editable']);
        $this->assertSame(self::AMOUNT, $tab['props']['guardians'][0]['answers']['incomeAmount']);
        $this->assertContains(['value' => (string) $this->occupationId, 'label' => self::OCCUPATION], $tab['props']['options']['occupations']);
    }
}
