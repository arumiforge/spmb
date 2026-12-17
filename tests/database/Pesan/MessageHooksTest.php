<?php

declare(strict_types=1);

use App\Libraries\ModuleRegistry;
use CodeIgniter\Events\Events;
use CodeIgniter\I18n\Time;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Services;
use Modules\Pendaftaran\Models\ClassStatementModel;
use Modules\Pendaftaran\Services\RegistrationService;
use Modules\Pengumuman\Models\AdmissionResultModel;
use Modules\Pengumuman\Models\AnnouncementModel;
use Modules\Pengumuman\Services\ResultPublisher;
use Modules\Pesan\Libraries\Drivers\Drivers;
use Modules\Pesan\Libraries\Drivers\FakeDriver;
use Modules\Pesan\Services\MessageHooks;
use Modules\Pesan\Services\MessageQueue;
use Tests\Support\Database\FastDatabase;
use Tests\Support\Pendaftaran\RegistrationFixtures;

/**
 * Automatic WhatsApp messages (D-125, D-158): "registration received" and "result published" are queued only with
 * the module on, a provider connected and the template active, once per child, and a failing queue never undoes
 * the registration or the publication.
 *
 * @internal
 */
final class MessageHooksTest extends CIUnitTestCase
{
    use FastDatabase;
    use RegistrationFixtures;

    protected $namespace;
    protected $refresh = true;

    protected function setUp(): void
    {
        parent::setUp();
        Drivers::use(new FakeDriver());
    }

    protected function tearDown(): void
    {
        Drivers::useDefault();
        MessageHooks::useQueue(null);
        Services::resetSingle('modules');
        parent::tearDown();
    }

    private function activate(string $code): void
    {
        db_connect()->table('notification_templates')->where('code', $code)->update(['is_active' => 1]);
    }

    /**
     * @return array<string, mixed>
     */
    private function register(): array
    {
        $this->makeWave();
        $classId = $this->regularClassId();

        return (new RegistrationService())->register([
            'class_type_id'       => $classId,
            'full_name'           => 'Ahmad Fauzi',
            'gender'              => 'L',
            'birth_place'         => 'Kudus',
            'birth_date'          => '2015-05-17',
            'nisn'                => '0123456789',
            'religion'            => 'Islam',
            'contact_phone'       => '081234567890',
            'contact_phone_owner' => 'mother',
            'guardians'           => ['father' => ['name' => 'Budi'], 'mother' => ['name' => 'Siti']],
            'statements'          => array_column(model(ClassStatementModel::class, false)->forClass($classId), 'id'),
        ])['registration'];
    }

    /**
     * @return array<string, mixed> the announcement row, with one approved result attached for $registrationId
     */
    private function resultAnnouncement(int $registrationId): array
    {
        $id = (int) model(AnnouncementModel::class, false)->insert([
            'academic_year_id' => $this->currentYearId(),
            'kind'             => 'result',
            'slug'             => 'hasil-' . bin2hex(random_bytes(3)),
            'title'            => 'Hasil Seleksi Gelombang 1',
            'body'             => 'Isi.',
            'status'           => 'approved',
            'publish_at'       => Time::now()->subMinutes(5)->toDateTimeString(),
        ]);
        model(AdmissionResultModel::class, false)->insert(['registration_id' => $registrationId, 'announcement_id' => $id, 'outcome' => 'diterima', 'status' => 'approved']);

        return model(AnnouncementModel::class, false)->find($id);
    }

    private function messages(): int
    {
        return db_connect()->table('notifications')->countAllResults();
    }

    public function testRegistrationReceivedIsQueuedOnceWhenEverythingIsOn(): void
    {
        $this->activate('pendaftaran_diterima');

        $registration = $this->register();

        $message = db_connect()->table('notifications')->get()->getRowArray();
        $this->assertNotNull($message, 'the event listener in Config/Events.php queued the message');
        $this->assertSame((string) $registration['id'], (string) $message['registration_id']);
        $this->assertSame('6281234567890', $message['recipient_phone']);
        $this->assertStringContainsString('Pendaftaran Ahmad Fauzi di', $message['body']);
        $this->assertStringContainsString('Nomor pendaftaran: ' . $registration['registration_number'], $message['body']);
        $this->seeInDatabase('notification_batches', ['kind' => 'event', 'event' => 'registration_received', 'total' => 1]);

        Events::trigger('registration_created', $registration);
        $this->assertSame(1, $this->messages(), 'the hook twice still queues one message');
    }

    public function testNothingIsQueuedUnlessModuleProviderAndTemplateAreOn(): void
    {
        $registration = $this->register();
        $this->assertSame(0, $this->messages(), 'template switched off');

        $this->activate('pendaftaran_diterima');
        Drivers::use(null);
        MessageHooks::registrationCreated($registration);
        $this->assertSame(0, $this->messages(), 'no provider');

        Drivers::use(new FakeDriver());
        Services::injectMock('modules', new ModuleRegistry(APPPATH . 'Modules', config('Features')->core, ['Pesan']));
        MessageHooks::registrationCreated($registration);
        $this->assertSame(0, $this->messages(), 'module off');

        Services::resetSingle('modules');
        MessageHooks::registrationCreated($registration);
        $this->assertSame(1, $this->messages());
    }

    public function testRegistrationSurvivesAFailingQueue(): void
    {
        $this->activate('pendaftaran_diterima');
        MessageHooks::useQueue(new class () extends MessageQueue {
            public function queueEvent(array $template, string $event, array $rows, ?string $title = null): ?array
            {
                throw new RuntimeException('WhatsApp queue is down');
            }
        });

        $registration = $this->register();

        $this->seeInDatabase('registrations', ['id' => $registration['id'], 'deleted_at' => null]);
        $this->seeInDatabase('audit_logs', ['event' => 'registration_created', 'subject_id' => (string) $registration['id']]);
        $this->assertSame(0, $this->messages());
    }

    public function testResultPublishedIsQueuedForEveryPublishedChild(): void
    {
        $this->activate('hasil_terbit');
        $budi         = $this->makeRegistration(['contact_phone' => '081234567001']);
        $citra        = $this->makeRegistration(['contact_phone' => '081234567002']);
        $announcement = $this->resultAnnouncement((int) $budi['id']);
        model(AdmissionResultModel::class, false)->insert(['registration_id' => $citra['id'], 'announcement_id' => $announcement['id'], 'outcome' => 'cadangan', 'status' => 'approved']);

        $this->assertSame(2, (new ResultPublisher())->publish($announcement));

        $this->assertSame(2, $this->messages());
        $this->seeInDatabase('notification_batches', ['kind' => 'event', 'event' => 'result_published', 'total' => 2]);
        $this->seeInDatabase('notifications', ['registration_id' => $budi['id'], 'recipient_phone' => '6281234567001']);

        Events::trigger('results_published', $announcement['id'], [$budi['id'], $citra['id']]);
        $this->assertSame(2, $this->messages(), 'published twice: still one message per child');
    }

    public function testPublicationSurvivesAFailingQueue(): void
    {
        $this->activate('hasil_terbit');
        $budi         = $this->makeRegistration();
        $announcement = $this->resultAnnouncement((int) $budi['id']);
        MessageHooks::useQueue(new class () extends MessageQueue {
            public function queueEvent(array $template, string $event, array $rows, ?string $title = null): ?array
            {
                throw new RuntimeException('WhatsApp queue is down');
            }
        });

        $this->assertSame(1, (new ResultPublisher())->publish($announcement));

        $this->seeInDatabase('announcements', ['id' => $announcement['id'], 'status' => 'published']);
        $this->seeInDatabase('admission_results', ['registration_id' => $budi['id'], 'status' => 'published']);
        $this->seeInDatabase('registrations', ['id' => $budi['id'], 'result_status' => 'published']);
        $this->assertSame(0, $this->messages());
    }

    public function testResultHookRunsAfterTheCommitSoADatabaseErrorCannotUndoThePublication(): void
    {
        $this->activate('hasil_terbit');
        $budi         = $this->makeRegistration();
        $announcement = $this->resultAnnouncement((int) $budi['id']);
        $depth        = null;
        MessageHooks::useQueue(new class ($depth) extends MessageQueue {
            public function __construct(private mixed &$depth)
            {
                parent::__construct();
            }

            public function queueEvent(array $template, string $event, array $rows, ?string $title = null): ?array
            {
                $this->depth = db_connect()->transDepth;
                // A failing query inside an open transaction would mark it failed and roll the publication back.
                db_connect()->query('SELECT * FROM no_such_table');

                return null;
            }
        });

        $this->assertSame(1, (new ResultPublisher())->publish($announcement));

        $this->assertSame(0, $depth, 'the hook ran outside the transaction');
        $this->seeInDatabase('announcements', ['id' => $announcement['id'], 'status' => 'published']);
        $this->seeInDatabase('registrations', ['id' => $budi['id'], 'result_status' => 'published']);
    }
}
