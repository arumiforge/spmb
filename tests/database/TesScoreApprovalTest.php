<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;
use Modules\Pendaftaran\Models\RegistrationModel;
use Modules\Tes\Libraries\PublishedScores;
use Modules\Tes\Models\TestComponentModel;
use Modules\Tes\Models\TestResultModel;
use Modules\Tes\Models\TestSummaryModel;
use Modules\Tes\Services\ScoreApproval;
use Tests\Support\Database\FastDatabase;
use Tests\Support\Tes\TesFixtures;

/**
 * Approving, announcing and reopening test results and the committee note (overhaul stage 12, D-123):
 * every rule of Services\ScoreApproval, versions, audit events, summary status and what applicants may see
 * (Libraries\PublishedScores).
 *
 * @internal
 */
final class TesScoreApprovalTest extends CIUnitTestCase
{
    use FastDatabase;
    use TesFixtures;

    protected $namespace;
    protected $refresh             = true;
    private int $componentSequence = 0;

    /**
     * @param array<string, mixed> $overrides
     */
    private function component(array $overrides = []): int
    {
        $this->componentSequence++;

        return (int) model(TestComponentModel::class, false)->insert($overrides + [
            'academic_year_id' => $this->currentYearId(),
            'code'             => 'k' . $this->componentSequence,
            'name'             => 'Komponen ' . $this->componentSequence,
            'kind'             => 'score',
            'min_score'        => 0,
            'max_score'        => 100,
            'weight'           => 1,
            'sort_order'       => $this->componentSequence,
            'is_active'        => 1,
        ]);
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function score(int $registrationId, int $componentId, array $overrides = []): int
    {
        return (int) model(TestResultModel::class, false)->insert($overrides + [
            'registration_id' => $registrationId,
            'component_id'    => $componentId,
            'score'           => 80,
            'status'          => 'draft',
            'version'         => 1,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function scoreRow(int $resultId): array
    {
        return (array) model(TestResultModel::class, false)->find($resultId);
    }

    private function staffId(): int
    {
        return (int) $this->makeStaff('admin')->id;
    }

    private function events(string $event, int $registrationId): int
    {
        return db_connect()->table('audit_logs')->where('event', $event)->where('subject_type', 'registrations')
            ->where('subject_id', (string) $registrationId)->countAllResults();
    }

    private function versions(int $resultId): int
    {
        return db_connect()->table('test_result_versions')->where('test_result_id', $resultId)->countAllResults();
    }

    private function refused(callable $call, string $message): void
    {
        try {
            $call();
            $this->fail('Expected a refusal: ' . $message);
        } catch (DomainException $e) {
            $this->assertSame($message, $e->getMessage());
        }
    }

    public function testApproveThenPublishMovesTheSummaryAlong(): void
    {
        $applicant = $this->makeApplicant();
        $id        = (int) $applicant['id'];
        $a         = $this->component(['name' => 'Akademik', 'weight' => 2]);
        $b         = $this->component(['name' => 'Baca Al-Qur\'an', 'kind' => 'grade', 'min_score' => null, 'max_score' => null, 'weight' => null, 'grade_options' => '["A","B","C"]']);
        $ra        = $this->score($id, $a, ['score' => 85.5, 'note' => 'Teliti']);
        $rb        = $this->score($id, $b, ['score' => null, 'grade' => 'A']);
        $staff     = $this->staffId();
        $service   = new ScoreApproval();

        $this->assertSame(2, $service->approve([$ra, $rb], $staff));

        $row = $this->scoreRow($ra);
        $this->assertSame('approved', $row['status']);
        $this->assertSame(2, (int) $row['version']);
        $this->assertSame($staff, (int) $row['approved_by']);
        $this->assertNotNull($row['approved_at']);
        $this->assertNull($row['published_at']);
        $this->assertSame(1, $this->versions($ra));
        $this->assertSame(1, $this->events('score_approved', $id), 'one event per registration');
        $this->assertSame('approved', model(TestSummaryModel::class, false)->forRegistration($id)['status']);
        $this->assertNull(PublishedScores::forRegistration($id), 'approved is not visible to applicants');

        $log = db_connect()->table('audit_logs')->where('event', 'score_approved')->get()->getRowArray();
        $this->assertStringContainsString('Akademik', (string) $log['description']);
        $this->assertSame(['Akademik' => 'Disetujui', 'Baca Al-Qur\'an' => 'Disetujui'], json_decode((string) $log['new_values'], true));

        // Publishing one of two leaves the summary approved: nothing for the applicant yet.
        $this->assertSame(1, $service->publish([$ra], $staff));
        $this->assertSame('approved', model(TestSummaryModel::class, false)->forRegistration($id)['status']);
        $this->assertNull(PublishedScores::forRegistration($id));

        $this->assertSame(1, $service->publish([$rb], $staff));
        $summary = model(TestSummaryModel::class, false)->forRegistration($id);
        $this->assertSame('published', $summary['status']);
        $this->assertNotNull($summary['published_at']);
        $this->assertSame(3, (int) $this->scoreRow($rb)['version']);
        $this->assertNotNull($this->scoreRow($rb)['published_at']);
        $this->assertSame(2, $this->events('score_published', $id));
        $this->assertSame(2, $this->versions($rb));

        $shown = PublishedScores::forRegistration($id);
        $this->assertSame([
            ['name' => 'Akademik', 'kind' => 'score', 'value' => '85,5'],
            ['name' => 'Baca Al-Qur\'an', 'kind' => 'grade', 'value' => 'A'],
        ], $shown['components']);
        $this->assertSame('85,5', $shown['total']);
        $this->assertSame('85,5', $shown['weightedTotal']);
        $this->assertStringNotContainsString('Teliti', (string) json_encode($shown));
    }

    public function testApproveRules(): void
    {
        $applicant = $this->makeApplicant();
        $id        = (int) $applicant['id'];
        $a         = $this->component(['name' => 'Akademik']);
        $off       = $this->component(['name' => 'Wawancara', 'is_active' => 0]);
        $draft     = $this->score($id, $a);
        $staff     = $this->staffId();
        $service   = new ScoreApproval();

        $other   = $this->makeApplicant(['full_name' => 'Budi Kosong', 'name_key' => 'budi kosong']);
        $empty   = $this->score((int) $other['id'], $a, ['score' => null, 'grade' => '  ']);
        $offline = $this->score((int) $other['id'], $off);

        $this->refused(static fn () => $service->approve([], $staff), lang('TesNilaiPersetujuan.nothingChosen'));
        $this->refused(static fn () => $service->approve([$draft, 99999], $staff), lang('TesNilaiPersetujuan.notFound'));
        $this->refused(static fn () => $service->approve([$draft, $empty], $staff), lang('TesNilaiPersetujuan.noValue', ['Akademik', 'Budi Kosong']));
        $this->refused(static fn () => $service->approve([$draft, $offline], $staff), lang('TesNilaiPersetujuan.inactive', ['Wawancara']));

        // Nothing was written by the refused calls.
        $this->assertSame('draft', $this->scoreRow($draft)['status']);
        $this->assertSame(1, (int) $this->scoreRow($draft)['version']);
        $this->assertSame(0, $this->versions($draft));
        $this->assertSame(0, $this->events('score_approved', $id));

        $service->approve([$draft], $staff);
        $this->refused(static fn () => $service->approve([$draft], $staff), lang('TesNilaiPersetujuan.notDraft', ['Akademik', $applicant['full_name']]));

        // Publish needs approved rows.
        $this->refused(static fn () => $service->publish([$empty], $staff), lang('TesNilaiPersetujuan.notApproved', ['Akademik', 'Budi Kosong']));
    }

    public function testCancelledAndDeletedRegistrationsAreRefused(): void
    {
        $a         = $this->component();
        $cancelled = $this->makeApplicant(['status' => 'cancelled']);
        $deleted   = $this->makeApplicant();
        $rc        = $this->score((int) $cancelled['id'], $a);
        $rd        = $this->score((int) $deleted['id'], $a, ['status' => 'approved', 'version' => 2]);
        model(RegistrationModel::class, false)->delete((int) $deleted['id']);
        $staff   = $this->staffId();
        $service = new ScoreApproval();

        $this->refused(static fn () => $service->approve([$rc], $staff), lang('TesNilaiPersetujuan.cancelled', [$cancelled['registration_number']]));
        $this->refused(static fn () => $service->publish([$rd], $staff), lang('TesNilaiPersetujuan.deleted'));
        $this->refused(static fn () => $service->reopen($rd, 'Salah ketik', $staff), lang('TesNilaiPersetujuan.deleted'));
        $this->refused(static fn () => $service->setRecommendation((int) $cancelled['id'], 'Catatan', $staff), lang('TesNilaiPersetujuan.cancelled', [$cancelled['registration_number']]));
        $this->assertSame('draft', $this->scoreRow($rc)['status']);
    }

    public function testReopenClearsApprovalAndPublishDate(): void
    {
        $applicant = $this->makeApplicant();
        $id        = (int) $applicant['id'];
        $a         = $this->component(['name' => 'Akademik']);
        $result    = $this->score($id, $a);
        $staff     = $this->staffId();
        $service   = new ScoreApproval();

        $this->refused(static fn () => $service->reopen($result, 'Salah ketik', $staff), lang('TesNilaiPersetujuan.notReopenable', ['Akademik', $applicant['full_name']]));

        $service->approve([$result], $staff);
        $service->publish([$result], $staff);
        $this->assertSame('published', model(TestSummaryModel::class, false)->forRegistration($id)['status']);
        $this->assertNotNull(PublishedScores::forRegistration($id));

        $this->refused(static fn () => $service->reopen($result, ' abc ', $staff), lang('TesNilaiPersetujuan.reasonRequired'));
        $this->refused(static fn () => $service->reopen($result, str_repeat('a', 256), $staff), lang('TesNilaiPersetujuan.reasonTooLong'));
        $this->refused(static fn () => $service->reopen(99999, 'Salah ketik', $staff), lang('TesNilaiPersetujuan.notFound'));

        $after = $service->reopen($result, 'Salah ketik nilai', $staff);

        $this->assertSame('draft', $after['status']);
        $this->assertSame(4, (int) $after['version']);
        $this->assertNull($after['approved_by']);
        $this->assertNull($after['approved_at']);
        $this->assertNull($after['published_at']);

        $summary = model(TestSummaryModel::class, false)->forRegistration($id);
        $this->assertSame('draft', $summary['status']);
        $this->assertNull($summary['published_at']);
        $this->assertNull(PublishedScores::forRegistration($id));

        $version = db_connect()->table('test_result_versions')->where('test_result_id', $result)->orderBy('version', 'DESC')->get()->getRowArray();
        $this->assertSame(4, (int) $version['version']);
        $this->assertSame('draft', $version['status']);
        $this->assertSame('Salah ketik nilai', $version['reason']);
        $this->assertSame($staff, (int) $version['changed_by']);

        $log = db_connect()->table('audit_logs')->where('event', 'score_reopened')->get()->getRowArray();
        $this->assertSame((string) $id, $log['subject_id']);
        $this->assertStringContainsString('Salah ketik nilai', (string) $log['description']);
    }

    public function testRecommendationIsSavedAuditedAndNeverShown(): void
    {
        $applicant = $this->makeApplicant();
        $id        = (int) $applicant['id'];
        $a         = $this->component();
        $result    = $this->score($id, $a);
        $staff     = $this->staffId();
        $service   = new ScoreApproval();

        $this->assertTrue($service->setRecommendation($id, '  Disarankan kelas tahfidz ', $staff));
        $this->assertSame('Disarankan kelas tahfidz', model(TestSummaryModel::class, false)->forRegistration($id)['recommendation']);
        $this->assertFalse($service->setRecommendation($id, 'Disarankan kelas tahfidz', $staff));
        $this->assertSame(1, $this->events('updated', $id));

        $this->refused(static fn () => $service->setRecommendation($id, str_repeat('x', 256), $staff), lang('TesNilaiPersetujuan.noteTooLong'));

        $service->approve([$result], $staff);
        $service->publish([$result], $staff);
        $this->assertStringNotContainsString('tahfidz', (string) json_encode(PublishedScores::forRegistration($id)));
        $this->assertSame('Disarankan kelas tahfidz', model(TestSummaryModel::class, false)->forRegistration($id)['recommendation'], 'recompute keeps the note');

        $this->assertTrue($service->setRecommendation($id, '', $staff));
        $this->assertNull(model(TestSummaryModel::class, false)->forRegistration($id)['recommendation']);
    }

    public function testPublishedScoresHideAComponentSwitchedOnLater(): void
    {
        $applicant = $this->makeApplicant();
        $id        = (int) $applicant['id'];
        $a         = $this->component();
        $result    = $this->score($id, $a, ['score' => 1250.25]);
        $staff     = $this->staffId();
        $service   = new ScoreApproval();

        $service->approve([$result], $staff);
        $service->publish([$result], $staff);
        $this->assertSame('1.250,25', PublishedScores::forRegistration($id)['components'][0]['value']);

        // A new active component without a published result: the stale summary must not leak a partial list.
        $this->component();
        $this->assertNull(PublishedScores::forRegistration($id));
    }

    public function testNumberFormat(): void
    {
        $this->assertSame('90', PublishedScores::number('90.00'));
        $this->assertSame('85,5', PublishedScores::number('85.50'));
        $this->assertSame('0', PublishedScores::number(0));
        $this->assertSame('100', PublishedScores::number('100.00'));
        $this->assertSame('1.250,25', PublishedScores::number(1250.25));
    }
}
