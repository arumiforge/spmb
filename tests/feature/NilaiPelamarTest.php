<?php

declare(strict_types=1);

use App\Libraries\ApplicantAccess;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;
use Modules\Kartu\Controllers\Periksa;
use Modules\Kartu\Services\CardPdf;
use Modules\Kartu\Services\CardTokenService;
use Modules\Pendaftaran\Controllers\CekStatus;
use Modules\Pendaftaran\Models\RegistrationModel;
use Modules\Pendaftaran\Services\RegistrationService;
use Modules\Tes\Models\TestComponentModel;
use Modules\Tes\Models\TestResultModel;
use Modules\Tes\Services\ScoreApproval;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Tes\TesFixtures;

/**
 * What applicants see of their test scores (overhaul stage 12, D-123, D-124): nothing before every score is
 * announced, on the status page, through the private link, in the card PDF or on the card check page; after the
 * announcement only the status page shows the values, never the staff note or the committee's recommendation.
 *
 * @internal
 */
final class NilaiPelamarTest extends CIUnitTestCase
{
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;
    use TesFixtures;

    private const NOTE           = 'Catatan rahasia petugas';
    private const RECOMMENDATION = 'Rekomendasi rahasia panitia';
    private const SCORE          = '87,25';
    private const GRADE          = 'Mumtaz';

    protected $namespace;
    protected $refresh = true;

    /**
     * @var array<string, mixed>
     */
    private array $applicant;

    private int $staffId;

    /**
     * @var array{score: int, grade: int}
     */
    private array $results;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fresh();

        $this->applicant = $this->makeApplicant();
        $this->staffId   = (int) $this->makeStaff('admin')->id;
        $year            = $this->currentYearId();
        $components      = model(TestComponentModel::class, false);
        $academic        = (int) $components->insert(['academic_year_id' => $year, 'code' => 'akd', 'name' => 'Akademik', 'kind' => 'score', 'min_score' => 0, 'max_score' => 100, 'weight' => 1, 'sort_order' => 1, 'is_active' => 1]);
        $quran           = (int) $components->insert(['academic_year_id' => $year, 'code' => 'bq', 'name' => 'Baca Al-Qur\'an', 'kind' => 'grade', 'grade_options' => '["Mumtaz","Jayyid"]', 'sort_order' => 2, 'is_active' => 1]);
        $results         = model(TestResultModel::class, false);
        $id              = (int) $this->applicant['id'];

        $this->results = [
            'score' => (int) $results->insert(['registration_id' => $id, 'component_id' => $academic, 'score' => 87.25, 'note' => self::NOTE, 'status' => 'draft', 'version' => 1]),
            'grade' => (int) $results->insert(['registration_id' => $id, 'component_id' => $quran, 'grade' => self::GRADE, 'note' => self::NOTE, 'status' => 'draft', 'version' => 1]),
        ];

        (new ScoreApproval())->setRecommendation($id, self::RECOMMENDATION, $this->staffId);
    }

    protected function tearDown(): void
    {
        $this->fresh();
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

    private function assertNoScores(string $text, string $where): void
    {
        foreach ([self::SCORE, '87.25', self::GRADE, self::NOTE, self::RECOMMENDATION] as $secret) {
            $this->assertStringNotContainsString($secret, $text, $where . ' shows "' . $secret . '"');
        }
    }

    private function assertNothingLeaks(string $state): void
    {
        // The status page.
        $page = $this->grant()->get('cek-status/data');
        $this->assertInertia($page, 'Pendaftaran/CekStatusData', function (array $props): void {
            $this->assertNull($props['test']['scores']);
            $this->assertSame('none', $props['areas'][3]['status'], 'no admission result is announced');
        });
        $this->assertNoScores((string) $page->response()->getBody(), $state . ': /cek-status/data');
        $this->fresh();

        // The private link opens the same page.
        $token = (new RegistrationService())->renewPrivateLink((int) $this->applicant['id']);
        $this->get('tautan/' . $token)->assertRedirectTo(site_url('cek-status/data'));
        $linked = $this->get('cek-status/data');
        $this->assertInertia($linked, 'Pendaftaran/CekStatusData', function (array $props): void {
            $this->assertNull($props['test']['scores']);
        });
        $this->assertNoScores((string) $linked->response()->getBody(), $state . ': /tautan');
        $this->fresh();

        $this->assertCardsShowNoScores($state);
    }

    private function assertCardsShowNoScores(string $state): void
    {
        // The card PDF and the data drawn on it.
        $pdf = $this->grant()->get('cek-status/kartu');
        $pdf->assertHeader('Content-Type', 'application/pdf');
        $this->assertNoScores(self::pdfText((string) $pdf->response()->getBody()), $state . ': card PDF');
        $applicant = model(RegistrationModel::class, false)->withStudent((int) $this->applicant['id']);
        $this->assertNoScores((string) json_encode(CardPdf::details($applicant)), $state . ': card details');
        $this->fresh();

        // The card check page.
        $token = (new CardTokenService())->tokenFor((int) $this->applicant['id']);
        $check = $this->get('kartu/' . $token);
        $check->assertOK();
        $this->assertNoScores((string) $check->response()->getBody(), $state . ': /kartu/<token>');
        $this->fresh();
    }

    public function testDraftScoresAreNeverShown(): void
    {
        $this->assertNothingLeaks('draft');
    }

    public function testApprovedScoresAreNeverShown(): void
    {
        (new ScoreApproval())->approve(array_values($this->results), $this->staffId);

        $this->assertNothingLeaks('approved');
    }

    public function testPartlyPublishedScoresAreNeverShown(): void
    {
        $service = new ScoreApproval();
        $service->approve(array_values($this->results), $this->staffId);
        $service->publish([$this->results['score']], $this->staffId);

        $this->assertNothingLeaks('partly published');
    }

    public function testReopenedScoresDisappearAgain(): void
    {
        $service = new ScoreApproval();
        $service->approve(array_values($this->results), $this->staffId);
        $service->publish(array_values($this->results), $this->staffId);
        $service->reopen($this->results['grade'], 'Salah tulis predikat', $this->staffId);

        $this->assertNothingLeaks('reopened');
    }

    public function testPublishedScoresShowOnTheStatusPageOnly(): void
    {
        $service = new ScoreApproval();
        $service->approve(array_values($this->results), $this->staffId);
        $service->publish(array_values($this->results), $this->staffId);

        $page = $this->grant()->get('cek-status/data');
        $this->assertInertia($page, 'Pendaftaran/CekStatusData', function (array $props): void {
            $scores = $props['test']['scores'];
            $this->assertSame([
                ['name' => 'Akademik', 'kind' => 'score', 'value' => self::SCORE],
                ['name' => 'Baca Al-Qur\'an', 'kind' => 'grade', 'value' => self::GRADE],
            ], $scores['components']);
            $this->assertSame(self::SCORE, $scores['total']);
            $this->assertSame(self::SCORE, $scores['weightedTotal']);
            $this->assertSame(['components', 'total', 'weightedTotal', 'publishedAt'], array_keys($scores));
            $this->assertNotSame('', $scores['publishedAt']);
            $this->assertSame('none', $props['areas'][3]['status'], 'scores never announce an admission result');
        });

        $body = (string) $page->response()->getBody();
        $this->assertStringContainsString(self::GRADE, $body);
        $this->assertStringNotContainsString(self::NOTE, $body);
        $this->assertStringNotContainsString(self::RECOMMENDATION, $body);
        $this->fresh();

        $this->assertCardsShowNoScores('published');
    }

    public function testCancelledRegistrationShowsNoScores(): void
    {
        $service = new ScoreApproval();
        $service->approve(array_values($this->results), $this->staffId);
        $service->publish(array_values($this->results), $this->staffId);
        db_connect()->table('registrations')->where('id', (int) $this->applicant['id'])->update(['status' => 'cancelled']);

        $this->assertInertia($this->grant()->get('cek-status/data'), 'Pendaftaran/CekStatusData', function (array $props): void {
            $this->assertNull($props['test']['scores']);
        });
    }
}
