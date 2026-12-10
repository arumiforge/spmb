<?php

declare(strict_types=1);

use App\Libraries\AuditLogger;
use App\Models\AuditLogModel;
use CodeIgniter\Events\Events;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Services;
use Modules\Berkas\Database\Seeds\InstallSeeder;
use Modules\Berkas\Models\DocumentTypeModel;
use Modules\Berkas\Services\UploadDrafts;
use Modules\Pendaftaran\Exceptions\RegistrationClosed;
use Modules\Pendaftaran\Exceptions\StatementsMissing;
use Modules\Pendaftaran\Models\ClassStatementModel;
use Modules\Pendaftaran\Models\GuardianModel;
use Modules\Pendaftaran\Models\RegistrationHistoryModel;
use Modules\Pendaftaran\Models\RegistrationModel;
use Modules\Pendaftaran\Models\RegistrationWaveModel;
use Modules\Pendaftaran\Services\RegistrationService;
use Modules\Pendaftaran\Services\RegistrationStatus;
use Modules\Pendaftaran\Services\WaveResolver;
use Modules\Pendaftaran\Services\WaveRules;
use Tests\Support\Database\FastDatabase;
use Tests\Support\Pendaftaran\RegistrationFixtures;

/**
 * Registrations on the new schema (D-115…D-121, D-127): number from the wave and class, the wave set by
 * the server, required statements, guardians, class and wave changes with a reason, status areas with
 * history, the wave resolver and the overlap check.
 *
 * @internal
 */
final class PendaftaranRegistrationServiceTest extends CIUnitTestCase
{
    use FastDatabase;
    use RegistrationFixtures;

    protected $namespace;
    protected $refresh = true;

    protected function tearDown(): void
    {
        setting()->forget('Pendaftaran.numberFormat');
        setting()->forget('Pendaftaran.onlineOpen');
        Events::removeAllListeners('registration_status_changed');
        parent::tearDown();
    }

    /**
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    private function input(array $overrides = []): array
    {
        $classId = (int) ($overrides['class_type_id'] ?? $this->regularClassId());

        return $overrides + [
            'class_type_id'       => $classId,
            'full_name'           => 'Ahmad Fauzi',
            'gender'              => 'L',
            'birth_place'         => 'Kudus',
            'birth_date'          => '2015-05-17',
            'nisn'                => '0123456789',
            'religion'            => 'Islam',
            'contact_phone'       => '081234567890',
            'contact_phone_owner' => 'mother',
            'guardians'           => ['father' => ['name' => 'Budi'], 'mother' => ['name' => 'Siti'], 'guardian' => ['name' => 'Nenek']],
            'statements'          => array_column(model(ClassStatementModel::class, false)->forClass($classId), 'id'),
        ];
    }

    public function testPublicRegistrationGetsNumberWaveHistoryAndConsent(): void
    {
        setting('Pendaftaran.numberFormat', '{YY}{G}{K}{NNN}');
        $this->makeWave(['number' => 1, 'opens_at' => '2027-01-01 08:00:00', 'closes_at' => '2027-01-31 23:59:59']);
        $second  = $this->makeWave(['number' => 2, 'opens_at' => '2027-02-01 08:00:00', 'closes_at' => '2027-02-28 23:59:59']);
        $tahfidz = $this->makeClassType(2, 'Kelas Tahfidz');

        $result = (new RegistrationService())->register($this->input(['class_type_id' => $tahfidz]), ['at' => new DateTimeImmutable('2027-02-03 10:00:00')]);
        $row    = $result['registration'];

        $this->assertSame('2722001', $row['registration_number'], 'year, wave 2, class 2, first number');
        $this->assertSame($second, (int) $row['wave_id'], 'the wave comes from the time of saving');
        $this->assertSame(['mandiri', 'public', 'registered'], [$row['method'], $row['channel'], $row['status']]);
        $this->assertSame(hash('sha256', $result['token']), $row['access_token_hash']);
        $this->assertSame([], $result['duplicates']);

        $guardians = model(GuardianModel::class, false)->forStudent((int) $row['student_id']);
        $this->assertSame(['father', 'mother'], array_keys($guardians), 'no guardian row without has_guardian');
        $this->seeInDatabase('consent_records', ['registration_id' => $row['id'], 'statement_code' => 'data_benar', 'answer' => 1]);
        $this->seeInDatabase('registration_history', ['registration_id' => $row['id'], 'area' => 'status', 'from_value' => null, 'to_value' => 'registered']);
        $this->seeInDatabase('audit_logs', ['event' => 'registration_created', 'subject_type' => 'registrations', 'subject_id' => $row['id']]);
    }

    public function testPublicFormIsClosedWithoutWaveSwitchOrRoom(): void
    {
        $service = new RegistrationService();
        $at      = new DateTimeImmutable('2027-01-10 10:00:00');

        $this->assertSame('no_wave', $service->publicClosedReason($at));

        $wave = $this->makeWave(['opens_at' => '2027-01-01 08:00:00', 'closes_at' => '2027-01-31 23:59:59', 'quota' => 1, 'quota_mode' => 'close']);
        $this->assertNull($service->publicClosedReason($at));
        $this->makeRegistration(['wave_id' => $wave]);
        $this->assertSame('full', $service->publicClosedReason($at));

        setting('Pendaftaran.onlineOpen', false);
        $this->assertSame('switched_off', $service->publicClosedReason($at));
        setting('Pendaftaran.onlineOpen', true);

        // The year's numbers are used up (D-117): closed too, so the page and the form agree.
        model(RegistrationWaveModel::class, false)->update($wave, ['quota_mode' => 'none']);
        setting('Pendaftaran.numberFormat', '{YY}{G}{K}{N}');
        db_connect()->table('registration_counters')->insert(['scope' => 'year:' . $this->currentYearId(), 'last_number' => 9, 'updated_at' => date('Y-m-d H:i:s')]);
        $this->assertSame('sequence_full', $service->publicClosedReason($at));
        setting()->forget('Pendaftaran.numberFormat');
        model(RegistrationWaveModel::class, false)->update($wave, ['quota_mode' => 'close']);
        setting('Pendaftaran.onlineOpen', false);

        try {
            $service->register($this->input(), ['at' => $at]);
            $this->fail('The public form must be closed.');
        } catch (RegistrationClosed $e) {
            $this->assertSame('switched_off', $e->reason);
        }

        // Staff may still use the backup form, also on a full wave.
        $row = $service->register($this->input(['notes' => 'Kuota penuh']), ['channel' => 'admin', 'staff_id' => null, 'wave_id' => $wave, 'at' => $at])['registration'];
        $this->assertSame(['dibantu', 'admin', 'Kuota penuh'], [$row['method'], $row['channel'], $row['notes']]);
    }

    public function testRequiredStatementsMustBeTicked(): void
    {
        $this->makeWave();

        try {
            (new RegistrationService())->register($this->input(['statements' => []]));
            $this->fail('A required statement was not ticked.');
        } catch (StatementsMissing $e) {
            $this->assertSame(['data_benar'], $e->codes);
        }

        $this->assertSame(0, model(RegistrationModel::class, false)->countAllResults());
        $this->dontSeeInDatabase('registration_counters', ['last_number >' => 0]);
    }

    public function testDuplicatesAreFlaggedNotBlocked(): void
    {
        $this->makeWave();
        $service = new RegistrationService();
        $first   = $service->register($this->input())['registration'];
        $second  = $service->register($this->input(['full_name' => 'Ahmad  FAUZI', 'nisn' => null]));

        $this->assertSame('1', (string) $second['registration']['possible_duplicate']);
        $this->assertSame([(int) $first['id']], array_map('intval', array_column($second['duplicates'], 'id')));

        $service->reviewDuplicate((int) $second['registration']['id'], 'Anak berbeda, nama sama.');
        $this->seeInDatabase('registrations', ['id' => $second['registration']['id'], 'possible_duplicate' => 0]);
    }

    public function testClassAndWaveChangesNeedAReasonAndKeepTheNumber(): void
    {
        $wave    = $this->makeWave();
        $other   = $this->makeWave();
        $tahfidz = $this->makeClassType(2, 'Kelas Tahfidz');
        $row     = $this->makeRegistration(['wave_id' => $wave]);
        $service = new RegistrationService();

        try {
            $service->changeClass((int) $row['id'], $tahfidz, '  ');
            $this->fail('A reason is required.');
        } catch (InvalidArgumentException $e) {
            $this->assertSame(lang('Pendaftaran.reasonRequired'), $e->getMessage());
        }

        $service->changeClass((int) $row['id'], $tahfidz, 'Orang tua memilih Tahfidz');
        $service->changeWave((int) $row['id'], $other, 'Tes susulan');

        $after = model(RegistrationModel::class, false)->find((int) $row['id']);
        $this->assertSame([$tahfidz, $other], [(int) $after['class_type_id'], (int) $after['wave_id']]);
        $this->assertSame([$row['registration_number'], (int) $row['initial_class_code'], (int) $row['initial_wave_number']], [$after['registration_number'], (int) $after['initial_class_code'], (int) $after['initial_wave_number']]);

        $history = model(RegistrationHistoryModel::class, false)->forRegistration((int) $row['id']);
        $this->assertEqualsCanonicalizing(['class', 'wave'], array_column($history, 'area'));
        $this->assertContains('Orang tua memilih Tahfidz', array_column($history, 'reason'));

        $year = $this->makeAcademicYear('2028/2029');
        $this->expectException(InvalidArgumentException::class);
        $service->changeWave((int) $row['id'], $this->makeWave(['academic_year_id' => $year]), 'Tahun lain');
    }

    public function testStatusAreasWriteHistoryAndAnEvent(): void
    {
        $row    = $this->makeRegistration();
        $events = [];
        Events::on('registration_status_changed', static function (int $id, string $area, string $from, string $to) use (&$events): void {
            $events[] = [$id, $area, $from, $to];
        });
        $status = new RegistrationStatus();

        $this->assertTrue($status->change((int) $row['id'], 'payment_status', 'lunas'));
        $this->assertFalse($status->change((int) $row['id'], 'payment_status', 'lunas'), 'no change, nothing written');
        $this->assertSame([[(int) $row['id'], 'payment_status', 'belum_bayar', 'lunas']], $events);
        $this->seeInDatabase('registration_history', ['registration_id' => $row['id'], 'area' => 'payment_status', 'from_value' => 'belum_bayar', 'to_value' => 'lunas']);

        // Exceptions need a reason (D-127); unknown areas and values are refused.
        foreach ([['reregistration_status', 'mengundurkan_diri', null], ['interview_status', 'pengecualian_disetujui', ''], ['payment_status', 'gratis', 'x'], ['rapor', 'ada', 'x']] as [$area, $value, $reason]) {
            try {
                $status->change((int) $row['id'], $area, $value, $reason);
                $this->fail("{$area} = {$value} must be refused.");
            } catch (InvalidArgumentException) {
                $this->assertTrue(true);
            }
        }

        $this->assertTrue($status->change((int) $row['id'], 'reregistration_status', 'mengundurkan_diri', 'Pindah ke luar kota'));
        $this->seeInDatabase('registration_history', ['registration_id' => $row['id'], 'area' => 'reregistration_status', 'reason' => 'Pindah ke luar kota']);
    }

    public function testWaveResolverAndStatus(): void
    {
        $yearId = $this->currentYearId();
        $first  = $this->makeWave(['opens_at' => '2027-01-01 08:00:00', 'closes_at' => '2027-01-31 23:59:59', 'announcement_at' => '2027-02-10 09:00:00']);
        $off    = $this->makeWave(['opens_at' => '2027-02-01 08:00:00', 'closes_at' => '2027-02-28 23:59:59', 'is_active' => 0]);
        $last   = $this->makeWave(['opens_at' => '2027-03-01 08:00:00', 'closes_at' => '2027-03-31 23:59:59', 'quota' => 1, 'quota_mode' => 'close']);

        $resolver = new WaveResolver();
        $this->assertSame($first, (int) $resolver->resolve($yearId, new DateTimeImmutable('2027-01-01 08:00:00'))['id']);
        $this->assertNull($resolver->resolve($yearId, new DateTimeImmutable('2027-01-01 07:59:59')), 'opens at a time, not a day');
        $this->assertNull($resolver->resolve($yearId, new DateTimeImmutable('2027-02-10 10:00:00')), 'switched off');
        $this->assertSame($last, (int) $resolver->next($yearId, new DateTimeImmutable('2027-02-10 10:00:00'))['id']);

        $waves = model(RegistrationWaveModel::class, false);
        $this->assertSame(WaveResolver::NOT_OPEN, $resolver->status($waves->find($first), new DateTimeImmutable('2026-12-31 10:00:00')));
        $this->assertSame(WaveResolver::OPEN, $resolver->status($waves->find($first), new DateTimeImmutable('2027-01-15 10:00:00')));
        $this->assertSame(WaveResolver::CLOSED, $resolver->status($waves->find($first), new DateTimeImmutable('2027-02-05 10:00:00')), 'closed until the announcement');
        $this->assertSame(WaveResolver::FINISHED, $resolver->status($waves->find($first), new DateTimeImmutable('2027-02-11 10:00:00')));
        $this->assertSame(WaveResolver::CLOSED, $resolver->status($waves->find($off), new DateTimeImmutable('2027-02-10 10:00:00')));

        $this->makeRegistration(['wave_id' => $last]);
        $this->assertSame(WaveResolver::CLOSED, $resolver->status($waves->find($last), new DateTimeImmutable('2027-03-10 10:00:00')), 'full');
    }

    public function testWaveRulesRefuseOverlapAndTakenNumbers(): void
    {
        $yearId = $this->currentYearId();
        $first  = $this->makeWave(['number' => 1, 'name' => 'Gelombang Satu', 'opens_at' => '2027-01-01 08:00:00', 'closes_at' => '2027-01-31 23:59:59', 'is_active' => 0]);
        $rules  = new WaveRules();
        $wave   = ['academic_year_id' => $yearId, 'number' => 2, 'opens_at' => '2027-02-01 08:00:00', 'closes_at' => '2027-02-28 23:59:59', 'quota_mode' => 'none'];

        $this->assertSame([], $rules->check($wave));
        $this->assertSame([], $rules->check(['number' => 1] + $wave + ['opens_at' => '2027-01-01 08:00:00'], $first), 'the wave itself does not count');

        $errors = $rules->check(['opens_at' => '2027-01-31 20:00:00'] + $wave);
        $this->assertSame(lang('Pendaftaran.waveRules.overlap', ['Gelombang Satu']), $errors['opens_at'], 'inactive waves count too');

        $errors = $rules->check(['number' => 1, 'closes_at' => '2027-02-01 08:00:00', 'quota_mode' => 'x', 'reregistration_starts_at' => '2027-03-05 08:00:00', 'reregistration_ends_at' => '2027-03-01 08:00:00'] + $wave);
        $this->assertSame(['number', 'closes_at', 'reregistration_ends_at', 'quota_mode'], array_keys($errors));
        $this->assertSame(lang('Pendaftaran.waveRules.numberTaken', [1]), $errors['number']);

        $this->assertArrayHasKey('number', $rules->check(['number' => 10] + $wave));
        $this->assertArrayHasKey('opens_at', $rules->check(['opens_at' => '2027-02-01'] + $wave));
    }

    public function testUploadDraftsAreAttachedInsideTheTransaction(): void
    {
        (new InstallSeeder(config('Database')))->run();
        $this->makeWave();
        $types  = model(DocumentTypeModel::class, false);
        $drafts = new UploadDrafts();
        $token  = UploadDrafts::newToken();
        $files  = [];

        foreach (['foto' => 'camera-rotated.jpg', 'sk-aktif' => 'sample.pdf'] as $code => $fixture) {
            $tmp = (string) tempnam(sys_get_temp_dir(), 'draft-test');
            copy(SUPPORTPATH . 'Berkas/' . $fixture, $tmp);
            $files[] = WRITEPATH . 'uploads/berkas/' . $drafts->store($token, $types->where('code', $code)->first(), $tmp, $fixture)['file_path'];
            @unlink($tmp);
        }

        // A failure after the documents were attached rolls everything back: no number, drafts kept.
        $audit = new class (model(AuditLogModel::class, false), config('Audit')) extends AuditLogger {
            public function log(string $event, ?string $subjectType = null, int|string|null $subjectId = null, ?array $old = null, ?array $new = null, ?string $description = null, ?int $userId = null): int
            {
                if ($event === 'registration_created') {
                    throw new RuntimeException('Audit failed');
                }

                return parent::log($event, $subjectType, $subjectId, $old, $new, $description, $userId);
            }
        };
        Services::injectMock('audit', $audit);

        try {
            (new RegistrationService())->register($this->input(), ['draft_token' => $token]);
            $this->fail('The audit failure must stop the registration.');
        } catch (RuntimeException $e) {
            $this->assertSame('Audit failed', $e->getMessage());
        } finally {
            Services::resetSingle('audit');
        }

        $this->assertSame(0, model(RegistrationModel::class, false)->countAllResults());
        $this->dontSeeInDatabase('registration_counters', ['last_number >' => 0]);
        $this->assertCount(2, $drafts->forToken($token));
        $this->seeNumRecords(0, 'student_documents', []);

        $row = (new RegistrationService())->register($this->input(), ['draft_token' => $token])['registration'];
        $this->seeNumRecords(2, 'student_documents', ['registration_id' => $row['id'], 'status' => 'diunggah']);
        $this->assertSame([], $drafts->forToken($token));

        foreach ($files as $file) {
            @unlink($file);
        }
    }
}
