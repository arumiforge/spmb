<?php

declare(strict_types=1);

use CodeIgniter\I18n\Time;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Test\TestResponse;
use Config\Services;
use Modules\DaftarUlang\Models\IncomeBandModel;
use Modules\DaftarUlang\Models\OccupationModel;
use Modules\Pendaftaran\Models\GuardianModel;
use Modules\Pengumuman\Models\AdmissionResultModel;
use Modules\Pengumuman\Models\AnnouncementModel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Pendaftaran\RegistrationFixtures;

/**
 * D-126 across stage 15: a child's interview holds an income amount (father), an income band (mother), an occupation
 * from the list and one typed in. Written through the real routes (draft, finish, reopen, finish again, confirmed
 * re-registration), none of it may show up in the Excel of Data Daftar Ulang or of Data Pendaftar, the PDF proof,
 * the Inertia props of the workspace for users without wawancara.* (Panitia, Admin Sekolah without the grant), the
 * props of Data Daftar Ulang, the dashboard and the registration detail (even for the interviewer), the audit log
 * rows of the interview and the registration history. The interviewer's own workspace props carry the answers, which
 * shows the search terms would be found where they leak.
 *
 * @internal
 */
final class DaftarUlangIncomeLeakTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;
    use RegistrationFixtures;

    private const AMOUNT     = '4500000';
    private const OCCUPATION = 'Juragan Tenun Rahasia';
    private const OTHER      = 'Pemahat Kayu Rahasia';
    private const BAND       = 'Rentang Rahasia Tujuh Juta';

    /**
     * Every way the secret values could be written.
     */
    private const SECRETS = [
        self::AMOUNT, '4.500.000', '4,500,000', '4500000.00', '4.500.000,00',
        self::OCCUPATION, self::OTHER, self::BAND,
    ];

    protected $namespace;
    protected $refresh = true;

    /**
     * @var array<string, mixed>
     */
    private array $registration;

    private int $id;
    private User $interviewer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fresh();

        $this->registration = $this->eligibleRegistration();
        $this->id           = (int) $this->registration['id'];
        $guardians          = model(GuardianModel::class, false);
        $father             = (int) $guardians->insert(['student_id' => $this->registration['student_id'], 'relation' => 'father', 'name' => 'Budi Santoso']);
        $mother             = (int) $guardians->insert(['student_id' => $this->registration['student_id'], 'relation' => 'mother', 'name' => 'Siti Aminah']);
        $occupationId       = (int) model(OccupationModel::class, false)->insert(['label' => self::OCCUPATION, 'sort_order' => 99, 'is_active' => 1]);
        $bandId             = (int) model(IncomeBandModel::class, false)->insert(['label' => self::BAND, 'min_amount' => '5000000.00', 'max_amount' => '10000000.00', 'sort_order' => 99, 'is_active' => 1]);
        $this->interviewer  = $this->staff('admin', ['wawancara.view', 'wawancara.edit']);

        $answers = [
            'guardians' => [
                $father => [
                    'occupation'         => (string) $occupationId,
                    'education_level_id' => '',
                    'income_status'      => 'known',
                    'income_mode'        => 'amount',
                    'income_amount'      => self::AMOUNT,
                    'income_band_id'     => '',
                    'dependants'         => '3',
                ],
                $mother => [
                    'occupation'         => 'lainnya',
                    'occupation_other'   => self::OTHER,
                    'education_level_id' => '',
                    'income_status'      => 'known',
                    'income_mode'        => 'band',
                    'income_amount'      => '',
                    'income_band_id'     => (string) $bandId,
                    'dependants'         => '',
                ],
            ],
            'notes' => 'Orang tua hadir.',
        ];
        $base = 'admin/daftar-ulang/' . $this->id;

        // Draft, finish, reopen, change the amount format, finish again; then the re-registration is confirmed.
        $this->as($this->interviewer)->post($base . '/wawancara', $answers)->assertRedirect();
        $this->as($this->interviewer)->post($base . '/wawancara/selesai', $answers)->assertRedirect();
        $this->as($this->interviewer)->post($base . '/wawancara/buka', ['reason' => 'Jumlah penghasilan perlu dicek lagi.'])->assertRedirect();
        $answers['guardians'][$father]['income_amount'] = '4.500.000';
        $this->as($this->interviewer)->post($base . '/wawancara/selesai', $answers)->assertRedirect();
        $this->as($this->interviewer)->post($base . '/mulai')->assertRedirect();
        $this->as($this->interviewer)->post($base . '/konfirmasi', ['reason' => 'Berkas asli menyusul minggu depan.'])->assertRedirect();

        $row = db_connect()->table('interview_guardians')->where('guardian_id', $father)->get()->getRowArray();
        $this->assertSame('4500000.00', $row['income_amount'] ?? null, 'The setup stored the amount.');
        $this->assertSame('selesai', $this->column('interview_status'));
        $this->assertSame('sudah', $this->column('reregistration_status'));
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

    private function as(User $user): self
    {
        $this->fresh();

        return $this->actingAs($user);
    }

    private function column(string $name): string
    {
        return (string) db_connect()->table('registrations')->select($name)->where('id', $this->id)->get()->getRowArray()[$name];
    }

    /**
     * @return array<string, mixed>
     */
    private function eligibleRegistration(): array
    {
        $registration   = $this->makeRegistration();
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

    private function assertNoSecret(string $haystack, string $where): void
    {
        foreach (self::SECRETS as $secret) {
            $this->assertStringNotContainsString($secret, $haystack, "{$where} shows \"{$secret}\".");
        }
    }

    /**
     * The whole Inertia page of a response (props, shared props, lazy props) and its raw body.
     */
    private function assertPageClean(TestResponse $result, string $where): void
    {
        $result->assertOK();
        $page = $this->inertiaPage($result);
        $this->assertNoSecret((string) json_encode($page, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $where);
        $this->assertNoSecret((string) $result->response()->getBody(), $where . ' (body)');
    }

    /**
     * Every cell of the first sheet of an Excel response, joined.
     */
    private function xlsxText(TestResponse $result): string
    {
        $result->assertOK();
        $file = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($file, (string) $result->response()->getBody());

        try {
            $book = IOFactory::load($file);
            $text = '';

            foreach ($book->getAllSheets() as $sheet) {
                foreach ($sheet->toArray() as $row) {
                    $text .= implode("\t", array_map(static fn ($cell): string => (string) $cell, $row)) . "\n";
                }
            }

            return $text;
        } finally {
            unlink($file);
        }
    }

    private static function pdfText(string $pdf): string
    {
        preg_match_all('#stream\r?\n(.*?)\r?\nendstream#s', $pdf, $streams);
        $text = '';

        foreach ($streams[1] as $stream) {
            $plain = @gzuncompress($stream);
            $text .= $plain === false ? $stream : $plain;
        }

        return $text;
    }

    public function testTheInterviewerSeesTheAnswersInTheWorkspace(): void
    {
        $page = $this->inertiaPage($this->as($this->interviewer)->get('admin/daftar-ulang/' . $this->id));
        $json = (string) json_encode($page, JSON_UNESCAPED_UNICODE);

        foreach ([self::AMOUNT, self::OCCUPATION, self::OTHER, self::BAND] as $value) {
            $this->assertStringContainsString($value, $json, "The search term \"{$value}\" is findable where it belongs.");
        }
    }

    public function testExportsAndProofHoldNoIncome(): void
    {
        $text = $this->xlsxText($this->as($this->interviewer)->get('admin/daftar-ulang/data/unduh'));
        $this->assertStringContainsString((string) $this->registration['registration_number'], $text, 'The child is in the export.');
        $this->assertNoSecret($text, 'The Data Daftar Ulang Excel');

        $text = $this->xlsxText($this->as($this->staff('superadmin', ['wawancara.view', 'wawancara.edit']))->get('admin/pendaftar/unduh'));
        $this->assertStringContainsString((string) $this->registration['registration_number'], $text, 'The child is in the export.');
        $this->assertNoSecret($text, 'The Data Pendaftar Excel');

        $result = $this->as($this->interviewer)->get('admin/daftar-ulang/' . $this->id . '/bukti');
        $result->assertOK();
        $result->assertHeader('Content-Type', 'application/pdf');
        $bytes = (string) $result->response()->getBody();
        $this->assertNoSecret(self::pdfText($bytes), 'The PDF proof');
        $this->assertNoSecret($bytes, 'The PDF proof (bytes)');
    }

    public function testWorkspaceWithoutTheInterviewPermissionHoldsNoAnswers(): void
    {
        foreach (['panitia' => $this->staff('panitia'), 'admin without the grant' => $this->staff('admin'), 'superadmin' => $this->staff('superadmin')] as $who => $user) {
            $result = $this->as($user)->get('admin/daftar-ulang/' . $this->id);
            $this->assertInertia($result, 'DaftarUlang/Workspace', function (array $props): void {
                $this->assertNotContains('wawancara', array_column($props['tabs'], 'key'), 'No interview tab.');
            });
            $this->assertPageClean($result, "The workspace for {$who}");

            // The same through a partial Inertia visit.
            $this->fresh();
            $partial = $this->actingAs($user)->withHeaders($this->inertiaHeaders())->get('admin/daftar-ulang/' . $this->id);
            $this->assertPageClean($partial, "The workspace for {$who} (Inertia visit)");
        }
    }

    public function testListsDashboardAndDetailHoldNoIncomeEvenForTheInterviewer(): void
    {
        foreach (['interviewer' => $this->interviewer, 'panitia' => $this->staff('panitia')] as $who => $user) {
            $this->assertPageClean($this->as($user)->get('admin/daftar-ulang/data'), "Data Daftar Ulang for {$who}");
            $this->assertPageClean($this->as($user)->get('admin/daftar-ulang/data?filter[wawancara]=selesai'), "Data Daftar Ulang (filtered) for {$who}");
            $this->assertPageClean($this->as($user)->get('admin'), "The dashboard for {$who}");
            $this->assertPageClean($this->as($user)->get('admin/daftar-ulang'), "The desk for {$who}");
            $this->assertPageClean($this->as($user)->get('admin/pendaftar/' . $this->id), "The registration detail for {$who}");
        }
    }

    public function testAuditLogAndHistoryHoldNoIncome(): void
    {
        $db = db_connect();

        // The list rows themselves (Pengaturan → Wawancara) are audited with their label; everything else may not.
        $audit     = $db->table('audit_logs')->whereNotIn('subject_type', ['occupations', 'income_bands', 'education_levels'])->get()->getResultArray();
        $interview = array_filter($audit, static fn (array $row): bool => str_starts_with((string) $row['event'], 'interview_'));
        $this->assertGreaterThanOrEqual(4, count($interview), 'The interview service wrote its audit rows.');
        $this->assertNoSecret((string) json_encode($audit, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'The audit log');

        // Changed answers are marked "diubah" only, the income columns folded into one `income` marker.
        foreach ($interview as $row) {
            foreach (['income_amount', 'income_band_id', 'income_status'] as $column) {
                $this->assertStringNotContainsString($column, (string) $row['new_values'] . (string) $row['old_values'], "Audit row {$row['id']} names {$column}.");
            }
        }

        $history = $db->table('registration_history')->where('registration_id', $this->id)->get()->getResultArray();
        $this->assertContains('interview_status', array_column($history, 'area'), 'The interview status changes are in the history.');
        $this->assertNoSecret((string) json_encode($history, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'The registration history');
    }
}
