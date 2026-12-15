<?php

declare(strict_types=1);

use App\Libraries\ApplicantAccess;
use App\Libraries\ModuleRegistry;
use CodeIgniter\I18n\Time;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;
use Modules\Kartu\Controllers\Periksa;
use Modules\Kartu\Services\CardPdf;
use Modules\Kartu\Services\CardTokenService;
use Modules\Pendaftaran\Controllers\CekStatus;
use Modules\Pendaftaran\Models\RegistrationModel;
use Modules\Pendaftaran\Services\RegistrationService;
use Modules\Pengumuman\Models\AdmissionResultModel;
use Modules\Pengumuman\Models\AnnouncementModel;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Pendaftaran\RegistrationFixtures;

/**
 * What applicants see of their admission result (overhaul stage 13, D-124, D-156): nothing until an approved
 * result is attached to a visible result announcement. Checked on every applicant route: the status page
 * (Inertia props and HTML), the private link, the card PDF and its details, and /kartu/<token>. Drafts,
 * results without an announcement, on a draft, future, deleted or general announcement, and cancelled
 * registrations never show; the visible result shows on the status page only, never on the card.
 *
 * @internal
 */
final class CekStatusHasilTest extends CIUnitTestCase
{
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;
    use RegistrationFixtures;

    private const NOTE   = 'Catatan rahasia hasil seleksi';
    private const CLASS_ = 'Kelas Penempatan Rahasia';
    private const TITLE  = 'Pengumuman Hasil Rahasia';

    protected $namespace;
    protected $refresh = true;

    /**
     * @var array<string, mixed>
     */
    private array $applicant;

    private int $resultId;
    private int $placedClass;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fresh();

        $this->applicant   = $this->makeRegistration(['full_name' => 'Ahmad Fauzi', 'name_key' => 'ahmad fauzi']);
        $this->placedClass = $this->makeClassType(7, self::CLASS_);
        $this->resultId    = (int) model(AdmissionResultModel::class, false)->insert([
            'registration_id' => $this->applicant['id'],
            'outcome'         => 'diterima',
            'class_type_id'   => $this->placedClass,
            'note'            => self::NOTE,
            'status'          => 'draft',
        ]);
    }

    protected function tearDown(): void
    {
        $this->fresh();
        Services::resetSingle('modules');
        parent::tearDown();
    }

    private function fresh(): void
    {
        $_SESSION = [];
        Services::resetSingle('applicantAccess');
        $throttler = service('throttler');

        foreach (['0.0.0.0', '127.0.0.1'] as $ip) {
            $throttler->remove(CekStatus::throttleKey($ip));
            $throttler->remove('cek-status-tautan-' . md5($ip));
            $throttler->remove(Periksa::throttleKey($ip));
        }
    }

    private function grant(): static
    {
        return $this->withSession([ApplicantAccess::SESSION_KEY => ['id' => (int) $this->applicant['id'], 'expires' => time() + 600]]);
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function announcement(array $overrides = []): int
    {
        return (int) model(AnnouncementModel::class, false)->insert($overrides + [
            'academic_year_id' => $this->currentYearId(),
            'kind'             => 'result',
            'slug'             => 'hasil-rahasia-' . bin2hex(random_bytes(3)),
            'title'            => self::TITLE,
            'body'             => 'Isi pengumuman.',
            'status'           => 'published',
            'publish_at'       => Time::now()->subHours(1)->toDateTimeString(),
        ]);
    }

    /**
     * @param array<string, mixed> $values
     */
    private function changeResult(array $values): void
    {
        model(AdmissionResultModel::class, false)->update($this->resultId, $values);
    }

    /**
     * The text drawn in a PDF (FPDF compresses page streams).
     */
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

    private function assertNoResult(string $text, string $where): void
    {
        foreach ([self::NOTE, self::CLASS_, self::TITLE, 'hasil-rahasia-'] as $secret) {
            $this->assertStringNotContainsString($secret, $text, $where . ' shows "' . $secret . '"');
        }
    }

    private function assertNothingLeaks(string $state): void
    {
        $page = $this->grant()->get('cek-status/data');
        $this->assertInertia($page, 'Pendaftaran/CekStatusData', function (array $props) use ($state): void {
            $this->assertNull($props['result'], $state);
            $area = array_column($props['areas'], null, 'key')['result'];
            $this->assertSame(['result', 'none', 'Belum diumumkan'], [$area['group'], $area['status'], $area['label']], $state);
        });
        $this->assertNoResult((string) $page->response()->getBody(), $state . ': /cek-status/data');
        $json = $this->withHeaders($this->inertiaHeaders())->grant()->get('cek-status/data');
        $this->assertNoResult((string) $json->response()->getBody(), $state . ': /cek-status/data (Inertia JSON)');
        $this->fresh();

        $token = (new RegistrationService())->renewPrivateLink((int) $this->applicant['id']);
        $this->get('tautan/' . $token)->assertRedirectTo(site_url('cek-status/data'));
        $linked = $this->get('cek-status/data');
        $this->assertInertia($linked, 'Pendaftaran/CekStatusData', function (array $props) use ($state): void {
            $this->assertNull($props['result'], $state . ' (private link)');
        });
        $this->assertNoResult((string) $linked->response()->getBody(), $state . ': /tautan');
        $this->fresh();

        $this->assertCardsShowNoResult($state);
    }

    private function assertCardsShowNoResult(string $state): void
    {
        $pdf = $this->grant()->get('cek-status/kartu');
        $pdf->assertHeader('Content-Type', 'application/pdf');
        $this->assertNoResult(self::pdfText((string) $pdf->response()->getBody()), $state . ': card PDF');
        $row = model(RegistrationModel::class, false)->withStudent((int) $this->applicant['id']);
        $this->assertNoResult((string) json_encode(CardPdf::details($row)), $state . ': card details');
        $this->fresh();

        $token = (new CardTokenService())->tokenFor((int) $this->applicant['id']);
        $check = $this->get('kartu/' . $token);
        $check->assertOK();
        $this->assertNoResult((string) $check->response()->getBody(), $state . ': /kartu/<token>');
        $this->fresh();
    }

    public function testDraftResultIsNeverShownEvenOnAVisibleAnnouncement(): void
    {
        $this->assertNothingLeaks('draft without announcement');

        $this->changeResult(['announcement_id' => $this->announcement()]);
        $this->assertNothingLeaks('draft on a visible announcement');
    }

    public function testApprovedResultWithoutAnnouncementIsNotShown(): void
    {
        $this->changeResult(['status' => 'approved']);

        $this->assertNothingLeaks('approved without announcement');
    }

    public function testApprovedResultOnADraftAnnouncementIsNotShown(): void
    {
        $this->changeResult(['status' => 'approved', 'announcement_id' => $this->announcement(['status' => 'draft'])]);

        $this->assertNothingLeaks('approved on a draft announcement');
    }

    public function testApprovedResultOnAFutureAnnouncementIsNotShown(): void
    {
        $this->changeResult(['status' => 'approved', 'announcement_id' => $this->announcement(['status' => 'approved', 'publish_at' => Time::now()->addHours(3)->toDateTimeString()])]);

        $this->assertNothingLeaks('approved on a future announcement');
    }

    public function testResultOnADeletedAnnouncementIsNotShown(): void
    {
        $announcement = $this->announcement();
        $this->changeResult(['status' => 'published', 'announcement_id' => $announcement]);
        model(AnnouncementModel::class, false)->delete($announcement);

        $this->assertNothingLeaks('published on a deleted announcement');
    }

    public function testResultOnAGeneralAnnouncementIsNotShown(): void
    {
        $this->changeResult(['status' => 'approved', 'announcement_id' => $this->announcement(['kind' => 'general'])]);

        $this->assertNothingLeaks('approved on a general announcement');
    }

    public function testCancelledRegistrationShowsNoResult(): void
    {
        $this->changeResult(['status' => 'published', 'announcement_id' => $this->announcement()]);
        db_connect()->table('registrations')->where('id', $this->applicant['id'])->update(['status' => 'cancelled']);

        $page = $this->grant()->get('cek-status/data');
        $this->assertInertia($page, 'Pendaftaran/CekStatusData', function (array $props): void {
            $this->assertNull($props['result']);
        });
        $this->assertNoResult((string) $page->response()->getBody(), 'cancelled');
    }

    public function testVisibleResultShowsOnTheStatusPageOnly(): void
    {
        $announcement = $this->announcement(['slug' => 'hasil-rahasia-gelombang-1']);
        $this->changeResult(['status' => 'approved', 'announcement_id' => $announcement]);
        setting('Pengumuman.resultNote', 'Daftar ulang mulai 1 April.');

        try {
            $page = $this->grant()->get('cek-status/data');
            $this->assertInertia($page, 'Pendaftaran/CekStatusData', function (array $props): void {
                $result = $props['result'];
                $this->assertSame('diterima', $result['outcome']);
                $this->assertSame('Diterima', $result['outcomeLabel']);
                $this->assertTrue($result['placed']);
                $this->assertSame(self::CLASS_, $result['className']);
                $this->assertSame(self::NOTE, $result['note']);
                $this->assertSame('Daftar ulang mulai 1 April.', $result['resultNote']);
                $this->assertSame(self::TITLE, $result['announcement']['title']);
                $this->assertSame(site_url('pengumuman/hasil-rahasia-gelombang-1'), $result['announcement']['url']);
                $this->assertSame(['outcome', 'outcomeLabel', 'placed', 'className', 'note', 'resultNote', 'announcement'], array_keys($result));

                $area = array_column($props['areas'], null, 'key')['result'];
                $this->assertSame(['result', 'published', 'Sudah diumumkan'], [$area['group'], $area['status'], $area['label']]);
            });
            $this->fresh();

            // The card and its check page never carry results.
            $this->assertCardsShowNoResult('visible');
        } finally {
            setting()->forget('Pengumuman.resultNote');
        }
    }

    public function testEnglishPageUsesItsOwnLabels(): void
    {
        $this->changeResult(['status' => 'approved', 'announcement_id' => $this->announcement()]);

        $this->assertInertia($this->grant()->get('en/cek-status/data'), 'Pendaftaran/CekStatusData', function (array $props): void {
            $area = array_column($props['areas'], null, 'key')['result'];
            $this->assertSame('Announced', $area['label']);
            $this->assertSame('Selection result', $props['t']['CekStatus']['resultTitle']);
        });
    }

    public function testNoResultAreaWithoutThePengumumanModule(): void
    {
        $this->changeResult(['status' => 'approved', 'announcement_id' => $this->announcement()]);
        Services::injectMock('modules', new ModuleRegistry(APPPATH . 'Modules', config('Features')->core, ['Pengumuman']));

        $this->assertInertia($this->grant()->get('cek-status/data'), 'Pendaftaran/CekStatusData', function (array $props): void {
            $this->assertNull($props['result']);
            $this->assertNotContains('result', array_column($props['areas'], 'key'));
        });
    }
}
