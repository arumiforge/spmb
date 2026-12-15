<?php

declare(strict_types=1);

use CodeIgniter\I18n\Time;
use CodeIgniter\Test\CIUnitTestCase;
use Modules\Pendaftaran\Models\RegistrationModel;
use Modules\Pengumuman\Models\AdmissionResultModel;
use Modules\Pengumuman\Models\AnnouncementModel;
use Modules\Pengumuman\Services\ResultPublisher;
use Tests\Support\Database\FastDatabase;
use Tests\Support\Pendaftaran\RegistrationFixtures;

/**
 * Visibility of announcements and admission results and the hourly publish step (overhaul stage 13, D-156).
 *
 * @internal
 */
final class PengumumanTerbitkanTest extends CIUnitTestCase
{
    use FastDatabase;
    use RegistrationFixtures;

    protected $namespace;
    protected $refresh = true;

    public function testVisibilityFollowsStatusAndPublishTime(): void
    {
        $past   = Time::now()->subHours(1)->toDateTimeString();
        $future = Time::now()->addHours(2)->toDateTimeString();

        $draft     = $this->announcement(['slug' => 'draf', 'status' => 'draft', 'publish_at' => $past]);
        $scheduled = $this->announcement(['slug' => 'nanti', 'status' => 'approved', 'publish_at' => $future]);
        $due       = $this->announcement(['slug' => 'sekarang', 'status' => 'approved', 'publish_at' => $past]);

        $visible = array_column(model(AnnouncementModel::class, false)->visible()->findAll(), 'id');

        $this->assertSame([$due], array_map('intval', $visible));
        $this->assertNull(model(AnnouncementModel::class, false)->findVisibleBySlug('draf'));
        $this->assertNull(model(AnnouncementModel::class, false)->findVisibleBySlug('nanti'));
        $this->assertNotNull(model(AnnouncementModel::class, false)->findVisibleBySlug('sekarang'));
        $this->assertFalse(AnnouncementModel::isVisible(model(AnnouncementModel::class, false)->find($draft)));
        $this->assertFalse(AnnouncementModel::isVisible(model(AnnouncementModel::class, false)->find($scheduled)));
    }

    public function testResultIsHiddenUntilItsAnnouncementIsVisibleAndPublishSyncsStatus(): void
    {
        $registration = $this->makeRegistration();
        $regId        = (int) $registration['id'];
        $announcement = $this->announcement(['kind' => 'result', 'slug' => 'hasil', 'status' => 'approved', 'publish_at' => Time::now()->addHours(1)->toDateTimeString()]);
        $results      = model(AdmissionResultModel::class, false);
        $resultId     = (int) $results->insert(['registration_id' => $regId, 'announcement_id' => $announcement, 'outcome' => 'diterima', 'status' => 'approved']);

        $this->assertNull($results->visibleForRegistration($regId));
        $this->assertSame(['announcements' => 0, 'results' => 0], (new ResultPublisher())->publishDue());

        model(AnnouncementModel::class, false)->update($announcement, ['publish_at' => Time::now()->subMinutes(1)->toDateTimeString()]);

        $visible = $results->visibleForRegistration($regId);
        $this->assertNotNull($visible);
        $this->assertSame('hasil', $visible['announcement_slug']);

        $this->assertSame(['announcements' => 1, 'results' => 1], (new ResultPublisher())->publishDue());
        $this->assertSame('published', $results->find($resultId)['status']);
        $this->assertSame('published', model(AnnouncementModel::class, false)->find($announcement)['status']);
        $this->assertSame('published', model(RegistrationModel::class, false)->find($regId)['result_status']);
        $this->assertSame(['announcements' => 0, 'results' => 0], (new ResultPublisher())->publishDue());
    }

    public function testDraftResultStaysHiddenOnAVisibleAnnouncement(): void
    {
        $regId        = (int) $this->makeRegistration()['id'];
        $announcement = $this->announcement(['kind' => 'result', 'slug' => 'hasil-2', 'status' => 'approved', 'publish_at' => Time::now()->subHours(1)->toDateTimeString()]);
        model(AdmissionResultModel::class, false)->insert(['registration_id' => $regId, 'announcement_id' => $announcement, 'outcome' => 'cadangan', 'status' => 'draft']);

        $this->assertNull(model(AdmissionResultModel::class, false)->visibleForRegistration($regId));
        (new ResultPublisher())->publishDue();
        $this->assertSame('none', model(RegistrationModel::class, false)->find($regId)['result_status']);
    }

    public function testOutcomeLabelsComeFromSettings(): void
    {
        $this->assertSame('Diterima', AdmissionResultModel::outcomeLabel('diterima'));
        $this->assertSame('lainnya', AdmissionResultModel::outcomeLabel('lainnya'));
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function announcement(array $overrides): int
    {
        return (int) model(AnnouncementModel::class, false)->insert($overrides + [
            'academic_year_id' => $this->currentYearId(),
            'kind'             => 'general',
            'title'            => 'Pengumuman ' . ($overrides['slug'] ?? ''),
            'body'             => 'Isi pengumuman.',
        ]);
    }
}
