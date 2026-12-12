<?php

declare(strict_types=1);

use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Modules\Tes\Controllers\Sesi;
use Modules\Tes\Models\TestHolidayModel;
use Modules\Tes\Models\TestRoomModel;
use Modules\Tes\Models\TestSessionModel;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Tes\TesFixtures;
use Tests\Support\Tes\TesJadwalHelpers;

/**
 * Test sessions (React pages Tes/Sesi and Tes/SesiBuatBanyak, overhaul stage 9): permissions, the paged list
 * with filters and seat counts, add/edit with the rules of D-059, confirmation of schedule changes,
 * (de)activate, delete, and the generator's preview and create steps.
 *
 * @internal
 */
final class TesJadwalSesiTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;
    use TesFixtures;
    use TesJadwalHelpers;

    protected $namespace;
    protected $refresh = true;

    /**
     * @param array<string, mixed> $props
     *
     * @return list<array<string, mixed>>
     */
    private static function rows(array $props): array
    {
        return $props['sessions']['data'];
    }

    public function testPermissions(): void
    {
        $id     = $this->makeSession();
        $routes = [
            ['get', 'admin/tes/sesi'],
            ['get', 'admin/tes/sesi/tambah'],
            ['post', 'admin/tes/sesi/tambah'],
            ['get', 'admin/tes/sesi/' . $id . '/ubah'],
            ['post', 'admin/tes/sesi/' . $id . '/ubah'],
            ['post', 'admin/tes/sesi/' . $id . '/nonaktifkan'],
            ['post', 'admin/tes/sesi/' . $id . '/aktifkan'],
            ['post', 'admin/tes/sesi/' . $id . '/hapus'],
            ['get', 'admin/tes/sesi/buat-banyak'],
            ['post', 'admin/tes/sesi/buat-banyak/pratinjau'],
            ['post', 'admin/tes/sesi/buat-banyak'],
        ];
        $denied = [$this->makeStaff('panitia'), $this->makeStaff('petugas_tes')];

        foreach ($routes as [$method, $url]) {
            $this->resetTesVisitor();
            $this->{$method}($url)->assertRedirectTo(site_url('masuk'));

            foreach ($denied as $user) {
                $this->actingAs($user)->{$method}($url)->assertRedirectTo(site_url('admin/akses-ditolak'));
            }
        }

        $this->assertSame(1, model(TestSessionModel::class)->countAllResults());
        $admin = $this->makeStaff('admin');
        $this->assertInertia($this->actingAs($admin)->get('admin/tes/sesi'), 'Tes/Sesi');
        $this->assertInertia($this->actingAs($admin)->get('admin/tes/sesi/buat-banyak'), 'Tes/SesiBuatBanyak');
    }

    public function testListPropsAndSeats(): void
    {
        $roomA = $this->makeRoom(['name' => 'Ruang Mawar', 'capacity' => 30]);
        $roomB = $this->makeRoom(['name' => 'Ruang Melati', 'is_active' => 0]);
        $wave  = $this->makeWave(['name' => 'Gelombang 1']);
        $s1    = $this->makeSession(['room_id' => $roomA, 'quota' => 2, 'wave_id' => $wave]);
        $s2    = $this->makeSession(['room_id' => $roomB, 'test_date' => '2027-06-14', 'is_active' => 0, 'label' => null]);
        $this->makeAssignment((int) $this->makeApplicant()['id'], $s1);
        $this->makeAssignment((int) $this->makeApplicant()['id'], $s1);
        $this->makeAssignment((int) $this->makeApplicant(['status' => 'cancelled'])['id'], $s2);

        $this->assertInertia($this->actingAs($this->makeStaff('admin'))->get('admin/tes/sesi'), 'Tes/Sesi', function (array $props) use ($s1, $s2, $roomA, $wave): void {
            $this->assertSame('Sesi Tes', $props['title']);
            $this->assertSame(['Dasbor', 'Tes', 'Sesi Tes'], array_column($props['breadcrumbs'], 'label'));
            $this->assertTrue($props['hasAny']);
            $this->assertNull($props['editing']);
            $this->assertSame([$s1, $s2], array_column(self::rows($props), 'id'));
            $this->assertSame([
                'id'       => $s1,
                'date'     => '2027-06-12',
                'day'      => 'Sabtu, 12 Juni 2027',
                'time'     => '07.30–09.30 WIB',
                'startsAt' => '07:30',
                'endsAt'   => '09:30',
                'label'    => 'Sesi 1',
                'notes'    => '',
                'room'     => ['id' => $roomA, 'name' => 'Ruang Mawar'],
                'wave'     => ['id' => $wave, 'name' => 'Gelombang 1'],
                'quota'    => 2,
                'filled'   => 2,
                'free'     => 0,
                'active'   => true,
                'past'     => false,
                'links'    => [
                    'update' => site_url('admin/tes/sesi/' . $s1 . '/ubah'),
                    'toggle' => site_url('admin/tes/sesi/' . $s1 . '/nonaktifkan'),
                    'delete' => null,
                ],
            ], self::rows($props)[0]);
            $second = self::rows($props)[1];
            $this->assertSame([0, 20, null, false], [$second['filled'], $second['free'], $second['wave'], $second['active']]);
            $this->assertNull($second['links']['delete'], 'a cancelled applicant still keeps the session');
            $this->assertSame(site_url('admin/tes/sesi/' . $s2 . '/aktifkan'), $second['links']['toggle']);

            $meta = $props['sessions']['meta'];
            $this->assertSame(['tanggal', 'jam'], $meta['sortable']);
            $this->assertSame('tanggal', $meta['sort']);
            $this->assertSame(['2027-06-12', '2027-06-14'], array_column($props['options']['dates'], 'value'));
            $this->assertSame('Senin, 14 Juni 2027', $props['options']['dates'][1]['label']);
            $this->assertSame('semua', $props['options']['waves'][0]['value']);
            $this->assertContains((string) $wave, array_column($props['options']['waves'], 'value'));
            $this->assertSame(['Ruang Mawar', 'Ruang Melati'], array_column($props['options']['rooms'], 'label'));

            $this->assertSame([['id' => $roomA, 'name' => 'Ruang Mawar', 'capacity' => 30, 'active' => true]], array_values(array_filter($props['form']['rooms'], static fn (array $r): bool => $r['active'])));
            $this->assertSame(['test_date' => '', 'starts_at' => '07:30', 'ends_at' => '09:30', 'room_id' => (string) $roomA], $props['form']['defaults']);
            $this->assertSame(999, $props['form']['quotaMax']);
            $this->assertSame(site_url('admin/tes/sesi/buat-banyak'), $props['links']['generator']);
        });
    }

    public function testListFiltersSearchAndSort(): void
    {
        $roomA = $this->makeRoom(['name' => 'Ruang Mawar']);
        $roomB = $this->makeRoom(['name' => 'Ruang Melati']);
        $wave  = $this->makeWave();
        $a     = $this->makeSession(['room_id' => $roomA, 'starts_at' => '10:00:00', 'ends_at' => '12:00:00', 'label' => 'Sesi Siang']);
        $b     = $this->makeSession(['room_id' => $roomB, 'test_date' => '2027-06-14', 'is_active' => 0, 'wave_id' => $wave, 'label' => 'Sesi Pagi']);
        $c     = $this->makeSession(['room_id' => $roomA, 'label' => 'Sesi Pagi']);
        $past  = $this->makeSession(['room_id' => $roomB, 'test_date' => '2026-01-10', 'label' => 'Sesi Lama']);
        $admin = $this->makeStaff('admin');
        $ids   = fn (string $query): array => array_column(self::rows($this->assertInertia($this->actingAs($admin)->get('admin/tes/sesi' . $query), 'Tes/Sesi')['props']), 'id');

        $this->assertSame([$c, $a, $b], $ids(''), 'from today on, by date then time');
        $this->assertSame([$b, $a, $c], $ids('?sort=-tanggal'));
        $this->assertSame([$c, $b, $a], $ids('?sort=jam'));
        $this->assertSame([$past], $ids('?filter[waktu]=lewat'));
        $this->assertSame([$past, $c, $a, $b], $ids('?filter[waktu]=semua'));
        $this->assertSame([$past], $ids('?filter[tanggal]=2026-01-10'), 'a date shows past sessions too');
        $this->assertSame([$c, $a], $ids('?filter[tanggal]=2027-06-12'));
        $this->assertSame([$b], $ids('?filter[gelombang]=' . $wave));
        $this->assertSame([$c, $a], $ids('?filter[gelombang]=semua'));
        $this->assertSame([$c, $a], $ids('?filter[ruang]=' . $roomA));
        $this->assertSame([$b], $ids('?filter[status]=nonaktif'));
        $this->assertSame([$c, $b], $ids('?q=pagi'));
        $this->assertSame([$b], $ids('?q=melati'));
        $this->assertSame([], $ids('?filter[tanggal]=2027-06-14&filter[status]=aktif'));
        $this->assertSame([$c, $a, $b], $ids('?filter[tanggal]=2030-01-01'), 'a date without sessions is ignored');
    }

    public function testEmptyAndOnlyPastSessions(): void
    {
        $admin = $this->makeStaff('admin');

        $this->assertInertia($this->actingAs($admin)->get('admin/tes/sesi'), 'Tes/Sesi', function (array $props): void {
            $this->assertFalse($props['hasAny']);
            $this->assertSame([], $props['sessions']['data']);
            $this->assertSame('Belum ada sesi tes', $props['t']['TesJadwal']['sessionEmptyTitle']);
            $this->assertSame([], $props['form']['rooms']);
        });

        $this->makeSession(['test_date' => '2026-01-10']);
        $this->assertInertia($this->actingAs($admin)->get('admin/tes/sesi'), 'Tes/Sesi', function (array $props): void {
            $this->assertTrue($props['hasAny']);
            $this->assertSame([], $props['sessions']['data']);
        });
    }

    public function testDialogRoutes(): void
    {
        $admin = $this->makeStaff('admin');
        $id    = $this->makeSession(['notes' => 'Bawa pensil']);

        $this->assertInertia($this->actingAs($admin)->get('admin/tes/sesi/tambah?tanggal=2027-06-20'), 'Tes/Sesi', function (array $props): void {
            $this->assertSame('new', $props['editing']);
            $this->assertSame('2027-06-20', $props['form']['defaults']['test_date']);
        });
        $this->assertInertia($this->actingAs($admin)->get('admin/tes/sesi/' . $id . '/ubah'), 'Tes/Sesi', function (array $props) use ($id): void {
            $this->assertSame($id, $props['editing']['id']);
            $this->assertSame('Bawa pensil', $props['editing']['notes']);
            $this->assertSame(site_url('admin/tes/sesi/' . $id . '/ubah'), $props['editing']['links']['update']);
        });
        $this->actingAs($admin)->get('admin/tes/sesi/999/ubah')->assertRedirectTo(site_url('admin/tes/sesi'));
    }

    public function testAdminAddsSessionWithRoomCapacityAsDefaultQuota(): void
    {
        $roomId = $this->makeRoom(['capacity' => 28]);
        $waveId = $this->makeWave();

        $result = $this->actingAs($this->makeStaff('admin'))->post('admin/tes/sesi/tambah', [
            'test_date' => '2027-06-14', 'starts_at' => '07:30', 'ends_at' => '09:30', 'room_id' => (string) $roomId,
            'quota'     => '', 'label' => 'Sesi 1', 'wave_id' => (string) $waveId, 'notes' => 'Bawa pensil 2B', 'is_active' => '1',
        ]);
        $result->assertRedirectTo(site_url('admin/tes/sesi') . '?filter%5Btanggal%5D=2027-06-14');
        $result->assertSessionHas('message');

        $row = model(TestSessionModel::class)->first();
        $this->assertSame([(string) $this->currentYearId(), '2027-06-14', '07:30:00', '09:30:00', '28', (string) $waveId, 'Sesi 1', 'Bawa pensil 2B'], [
            (string) $row['academic_year_id'], $row['test_date'], $row['starts_at'], $row['ends_at'], (string) $row['quota'], (string) $row['wave_id'], $row['label'], $row['notes'],
        ]);
        $this->seeInDatabase('audit_logs', ['event' => 'created', 'subject_type' => 'test_sessions']);
    }

    /**
     * @param array<string, string> $override
     */
    #[DataProvider('provideInvalidSessionsAreRefused')]
    public function testInvalidSessionsAreRefused(array $override, string $field, string $message): void
    {
        $roomId = $this->makeRoom();
        $this->makeRoom(['name' => 'Gudang', 'is_active' => 0]);
        $this->makeSession(['room_id' => $roomId, 'test_date' => '2027-06-14', 'starts_at' => '07:30:00', 'ends_at' => '09:30:00']);
        model(TestHolidayModel::class)->insert(['date' => '2027-06-17', 'note' => 'Idul Adha']);
        $override = array_map(static fn (string $value): string => $value === 'INACTIVE' ? (string) model(TestRoomModel::class)->where('name', 'Gudang')->first()['id'] : $value, $override);

        $this->actingAs($this->makeStaff('admin'))->post('admin/tes/sesi/tambah', $override + [
            'test_date' => '2027-06-14', 'starts_at' => '10:00', 'ends_at' => '12:00', 'room_id' => (string) $roomId, 'quota' => '20', 'is_active' => '1',
        ])->assertSessionHas('errors');

        $this->assertStringContainsString($message, session('errors')[$field] ?? '');
        $this->assertSame(1, model(TestSessionModel::class)->countAllResults());
    }

    /**
     * @return iterable<string, array{array<string, string>, string, string}>
     */
    public static function provideInvalidSessionsAreRefused(): iterable
    {
        yield 'end before start' => [['starts_at' => '10:00', 'ends_at' => '09:00'], 'ends_at', 'setelah jam mulai'];

        yield 'quota zero' => [['quota' => '0'], 'quota', '1 sampai 999'];

        yield 'quota too big' => [['quota' => '1000'], 'quota', '1 sampai 999'];

        yield 'bad date' => [['test_date' => '2027-02-30'], 'test_date', 'Tanggal'];

        yield 'holiday' => [['test_date' => '2027-06-17'], 'test_date', 'hari libur'];

        yield 'overlap' => [['starts_at' => '09:00', 'ends_at' => '11:00'], 'starts_at', 'bertabrakan'];

        yield 'inactive room' => [['room_id' => 'INACTIVE'], 'room_id', 'sedang tidak dipakai'];
    }

    public function testSameTimeInAnotherRoomAndBackToBackAreAllowed(): void
    {
        $roomA = $this->makeRoom();
        $roomB = $this->makeRoom();
        $this->makeSession(['room_id' => $roomA]);
        $admin = $this->makeStaff('admin');
        $base  = ['test_date' => '2027-06-12', 'quota' => '20', 'is_active' => '1'];

        $this->actingAs($admin)->post('admin/tes/sesi/tambah', $base + ['starts_at' => '07:30', 'ends_at' => '09:30', 'room_id' => (string) $roomB])->assertSessionMissing('errors');
        $this->actingAs($admin)->post('admin/tes/sesi/tambah', $base + ['starts_at' => '09:30', 'ends_at' => '11:30', 'room_id' => (string) $roomA])->assertSessionMissing('errors');
        $this->assertSame(3, model(TestSessionModel::class)->countAllResults());
    }

    public function testQuotaNeverBelowSeatsTaken(): void
    {
        $id = $this->makeSession(['quota' => 20]);
        $this->makeAssignment((int) $this->makeApplicant()['id'], $id);
        $this->makeAssignment((int) $this->makeApplicant()['id'], $id);
        $this->makeAssignment((int) $this->makeApplicant(['status' => 'cancelled'])['id'], $id);
        $session = model(TestSessionModel::class)->find($id);
        $admin   = $this->makeStaff('admin');
        $post    = ['test_date' => '2027-06-12', 'starts_at' => '07:30', 'ends_at' => '09:30', 'room_id' => (string) $session['room_id'], 'is_active' => '1'];

        $this->actingAs($admin)->post('admin/tes/sesi/' . $id . '/ubah', $post + ['quota' => '1'])->assertSessionHas('errors');
        $this->assertStringContainsString('Sudah ada 2 peserta', session('errors')['quota']);

        $this->resetTesVisitor();
        $this->actingAs($admin)->post('admin/tes/sesi/' . $id . '/ubah', $post + ['quota' => '2'])->assertSessionMissing('errors');
        $this->assertSame('2', (string) model(TestSessionModel::class)->find($id)['quota'], 'cancelled applicants free their seat');
    }

    public function testScheduleChangeWithParticipantsNeedsConfirmation(): void
    {
        $id        = $this->makeSession();
        $applicant = $this->makeApplicant();
        $this->makeAssignment((int) $applicant['id'], $id, ['seat_number' => 4]);
        $session = model(TestSessionModel::class)->find($id);
        $admin   = $this->makeStaff('admin');
        $post    = ['test_date' => '2027-06-14', 'starts_at' => '08:00', 'ends_at' => '10:00', 'room_id' => (string) $session['room_id'], 'quota' => '20', 'is_active' => '1'];

        $this->actingAs($admin)->post('admin/tes/sesi/' . $id . '/ubah', $post)->assertSessionHas('errors');
        $this->assertSame('2027-06-12', model(TestSessionModel::class)->find($id)['test_date'], 'not changed before confirmation');
        $this->assertStringContainsString('sudah punya 1 peserta', session('errors')['confirm']);
        $this->assertStringContainsString('tanggal tes, jam mulai, jam selesai', session('errors')['confirm']);

        $this->resetTesVisitor();
        $this->actingAs($admin)->post('admin/tes/sesi/' . $id . '/ubah', $post + ['confirm' => '1'])->assertSessionHas('message');
        $row = model(TestSessionModel::class)->find($id);
        $this->assertSame(['2027-06-14', '08:00:00'], [$row['test_date'], $row['starts_at']]);
        $this->seeInDatabase('test_assignments', ['registration_id' => $applicant['id'], 'session_id' => $id, 'seat_number' => 4]);
        $this->seeInDatabase('audit_logs', ['event' => 'updated', 'subject_type' => 'test_sessions', 'subject_id' => (string) $id]);

        // Label and quota changes do not ask.
        $this->resetTesVisitor();
        $this->actingAs($admin)->post('admin/tes/sesi/' . $id . '/ubah', $post + ['label' => 'Sesi Pagi', 'confirm' => '0'])->assertSessionHas('message');
        $this->assertSame('Sesi Pagi', model(TestSessionModel::class)->find($id)['label']);
    }

    public function testDeactivateActivateAndDelete(): void
    {
        $admin = $this->makeStaff('admin');
        $id    = $this->makeSession();

        $this->actingAs($admin)->post('admin/tes/sesi/' . $id . '/nonaktifkan')->assertSessionHas('message');
        $this->assertSame('0', (string) model(TestSessionModel::class)->find($id)['is_active']);
        $this->actingAs($admin)->post('admin/tes/sesi/' . $id . '/aktifkan');
        $this->assertSame('1', (string) model(TestSessionModel::class)->find($id)['is_active']);
        $this->seeInDatabase('audit_logs', ['event' => 'updated', 'subject_type' => 'test_sessions', 'subject_id' => (string) $id]);

        $used = $this->makeSession(['starts_at' => '10:00:00', 'ends_at' => '12:00:00']);
        $this->makeAssignment((int) $this->makeApplicant(['status' => 'cancelled'])['id'], $used);
        $this->resetTesVisitor();
        $this->actingAs($admin)->post('admin/tes/sesi/' . $used . '/hapus')->assertSessionHas('error');
        $this->assertStringContainsString('sudah ada 1 pendaftar', session('error'));
        $this->assertNotNull(model(TestSessionModel::class)->find($used), 'kept while any applicant is recorded');

        $this->resetTesVisitor();
        $this->actingAs($admin)->post('admin/tes/sesi/' . $id . '/hapus')->assertSessionHas('message');
        $this->assertNull(model(TestSessionModel::class)->find($id));
        $this->assertNotNull(model(TestSessionModel::class)->withDeleted()->find($id), 'soft delete');
        $this->seeInDatabase('audit_logs', ['event' => 'deleted', 'subject_type' => 'test_sessions', 'subject_id' => (string) $id]);
        $this->actingAs($admin)->get('admin/tes/sesi/' . $id . '/ubah')->assertRedirectTo(site_url('admin/tes/sesi'));
    }

    public function testGeneratorPage(): void
    {
        $admin = $this->makeStaff('admin');
        $room  = $this->makeRoom(['name' => 'Aula', 'capacity' => 40]);
        $this->makeRoom(['name' => 'Gudang', 'is_active' => 0]);

        $this->assertInertia($this->actingAs($admin)->get('admin/tes/sesi/buat-banyak'), 'Tes/SesiBuatBanyak', function (array $props) use ($room): void {
            $this->assertSame('Buat Banyak Sesi', $props['title']);
            $this->assertSame(['Dasbor', 'Tes', 'Sesi Tes', 'Buat Banyak Sesi'], array_column($props['breadcrumbs'], 'label'));
            $this->assertNull($props['preview']);
            $this->assertSame([['id' => $room, 'name' => 'Aula', 'capacity' => 40]], $props['rooms']);
            $this->assertSame(['1', '2', '3', '4', '5', '6'], $props['values']['weekdays']);
            $this->assertSame([(string) $room], $props['values']['rooms']);
            $this->assertSame([['start' => '07:30', 'end' => '09:30']], $props['values']['slots']);
            $this->assertSame(['', 'Sesi {n}'], [$props['values']['wave_id'], $props['values']['label']]);
            $this->assertSame(['maxSlots' => 8, 'maxDays' => 366, 'maxSessions' => 1000, 'duration' => 120], $props['limits']);
            $this->assertSame(site_url('admin/tes/sesi/buat-banyak/pratinjau'), $props['links']['preview']);
            $this->assertSame('Senin', $props['t']['TesJadwal']['weekdayNames'][1]);
        });
    }

    public function testGeneratorPreviewThenCreate(): void
    {
        $admin = $this->makeStaff('admin');
        $room  = $this->makeRoom(['name' => 'Aula', 'capacity' => 40]);
        model(TestHolidayModel::class)->insert(['date' => '2027-06-05', 'note' => 'Rapat guru']);
        $post = [
            'date_from' => '2027-06-01', 'date_to' => '2027-06-12', 'weekdays' => ['6'],
            'slots'     => [['start' => '07:30', 'end' => '09:30'], ['start' => '10:00', 'end' => '']], 'rooms' => [(string) $room], 'wave_id' => '', 'label' => 'Sesi {n}',
        ];

        $result = $this->actingAs($admin)->post('admin/tes/sesi/buat-banyak/pratinjau', $post);
        $result->assertRedirectTo(site_url('admin/tes/sesi/buat-banyak'));
        $this->assertSame(0, model(TestSessionModel::class)->countAllResults(), 'a preview writes nothing');
        $this->assertIsArray(session(Sesi::PREVIEW_KEY));

        $page = $this->assertInertia($this->actingAs($admin)->withSession()->get('admin/tes/sesi/buat-banyak'), 'Tes/SesiBuatBanyak', function (array $props): void {
            $preview = $props['preview'];
            $this->assertSame([2, 80], [$preview['count'], $preview['seats']]);
            $this->assertSame([['date' => '2027-06-05', 'day' => 'Sabtu, 5 Juni 2027', 'note' => 'Rapat guru']], $preview['skippedHolidays']);
            $this->assertSame([], $preview['skippedOverlaps']);
            $this->assertCount(1, $preview['days']);
            $this->assertSame(['2027-06-12', 'Sabtu, 12 Juni 2027', 2, 80], [$preview['days'][0]['date'], $preview['days'][0]['day'], $preview['days'][0]['sessions'], $preview['days'][0]['seats']]);
            $this->assertSame(['time' => '10.00–12.00 WIB', 'room' => 'Aula', 'label' => 'Sesi 2', 'quota' => 40], $preview['days'][0]['rows'][1]);
            $this->assertSame([['start' => '07:30', 'end' => '09:30'], ['start' => '10:00', 'end' => '12:00']], $preview['input']['slots']);
            $this->assertSame([6], $preview['input']['weekdays']);
            $this->assertSame(['2027-06-01', '2027-06-12', ['6']], [$props['values']['date_from'], $props['values']['date_to'], $props['values']['weekdays']], 'the form keeps the choice');
        });
        $this->assertNull(session(Sesi::PREVIEW_KEY), 'the preview is shown once');

        // "Buat N sesi" sends the previewed input.
        $this->resetTesVisitor();
        $result = $this->actingAs($admin)->post('admin/tes/sesi/buat-banyak', $page['props']['preview']['input']);
        $result->assertRedirectTo(site_url('admin/tes/sesi'));
        $result->assertSessionHas('message', '2 sesi tes berhasil dibuat.');
        $this->assertSame(2, model(TestSessionModel::class)->countAllResults());
        $this->seeInDatabase('test_sessions', ['test_date' => '2027-06-12', 'starts_at' => '10:00:00', 'ends_at' => '12:00:00', 'label' => 'Sesi 2', 'quota' => 40]);
        $this->seeInDatabase('audit_logs', ['event' => 'sessions_generated', 'subject_type' => 'test_sessions']);

        // Again: every time is taken now, so nothing is made and the page shows why.
        $this->resetTesVisitor();
        $result = $this->actingAs($admin)->post('admin/tes/sesi/buat-banyak', $post);
        $result->assertRedirectTo(site_url('admin/tes/sesi/buat-banyak'));
        $result->assertSessionHas('error', lang('TesJadwal.genNothing'));
        $this->assertSame(2, model(TestSessionModel::class)->countAllResults());
        $this->assertInertia($this->withSession()->get('admin/tes/sesi/buat-banyak'), 'Tes/SesiBuatBanyak', function (array $props): void {
            $this->assertSame(0, $props['preview']['count']);
            $this->assertCount(2, $props['preview']['skippedOverlaps']);
        });
    }

    public function testGeneratorPreviewErrors(): void
    {
        $admin = $this->makeStaff('admin');
        $room  = $this->makeRoom();
        $post  = [
            'date_from' => '2027-06-01', 'date_to' => '2027-06-12', 'weekdays' => [],
            'slots'     => [['start' => '07:30', 'end' => '09:30'], ['start' => '09:00', 'end' => '10:00']], 'rooms' => [(string) $room], 'wave_id' => '', 'label' => '',
        ];

        $result = $this->actingAs($admin)->post('admin/tes/sesi/buat-banyak/pratinjau', $post);
        $result->assertRedirectTo(site_url('admin/tes/sesi/buat-banyak'));
        $result->assertSessionHas('errors');
        $this->assertSame('Pilih minimal satu hari.', session('errors')['weekdays']);
        $this->assertStringContainsString('bertabrakan', session('errors')['slots']);
        $this->assertNull(session(Sesi::PREVIEW_KEY));
        $this->assertSame(0, model(TestSessionModel::class)->countAllResults());
    }
}
