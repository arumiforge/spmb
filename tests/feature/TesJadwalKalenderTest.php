<?php

declare(strict_types=1);

use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Modules\Tes\Models\TestHolidayModel;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Tes\TesFixtures;
use Tests\Support\Tes\TesJadwalHelpers;

/**
 * Test calendar (React page Tes/Kalender, overhaul stage 9): one month of sessions and seats, holidays,
 * adding a holiday (one date or a range) and deleting one. Permission tes.atur.
 *
 * @internal
 */
final class TesJadwalKalenderTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;
    use TesFixtures;
    use TesJadwalHelpers;

    protected $namespace;
    protected $refresh = true;

    public function testPermissions(): void
    {
        $id     = (int) model(TestHolidayModel::class)->insert(['date' => '2027-06-17', 'note' => 'Idul Adha']);
        $denied = [$this->makeStaff('panitia'), $this->makeStaff('petugas_tes')];
        $routes = [['get', 'admin/tes/kalender'], ['post', 'admin/tes/kalender/libur'], ['post', 'admin/tes/kalender/libur/' . $id . '/hapus']];

        foreach ($routes as [$method, $url]) {
            $this->resetTesVisitor();
            $this->{$method}($url)->assertRedirectTo(site_url('masuk'));

            foreach ($denied as $user) {
                $this->actingAs($user)->{$method}($url)->assertRedirectTo(site_url('admin/akses-ditolak'));
            }
        }

        $this->assertNotNull(model(TestHolidayModel::class)->find($id));
        $this->assertInertia($this->actingAs($this->makeStaff('admin'))->get('admin/tes/kalender'), 'Tes/Kalender');
    }

    public function testMonthShowsSessionsSeatsAndHolidays(): void
    {
        $roomId = $this->makeRoom(['name' => 'Ruang Mawar']);
        $s      = $this->makeSession(['quota' => 10, 'room_id' => $roomId]);
        $this->makeSession(['quota' => 5, 'room_id' => $roomId, 'starts_at' => '10:00:00', 'ends_at' => '12:00:00', 'label' => 'Sesi 2', 'is_active' => 0]);
        $this->makeAssignment((int) $this->makeApplicant()['id'], $s);
        $holiday = (int) model(TestHolidayModel::class)->insert(['date' => '2027-06-17', 'note' => 'Idul Adha']);
        model(TestHolidayModel::class)->insert(['date' => '2027-07-01', 'note' => 'Libur semester']);
        model(TestHolidayModel::class)->insert(['date' => '2027-05-30', 'note' => 'Bulan lalu']);

        $this->assertInertia($this->actingAs($this->makeStaff('admin'))->get('admin/tes/kalender?bulan=2027-06'), 'Tes/Kalender', function (array $props) use ($s, $holiday): void {
            $this->assertSame('Kalender Tes', $props['title']);
            $this->assertSame(['Dasbor', 'Tes', 'Kalender Tes'], array_column($props['breadcrumbs'], 'label'));
            $this->assertSame(['2027-06', 'Juni 2027', '2027-05', '2027-07'], [$props['month'], $props['monthLabel'], $props['prev'], $props['next']]);
            $this->assertSame(date('Y-m'), $props['thisMonth']);
            $this->assertSame(['days' => 1, 'sessions' => 2, 'filled' => 1, 'quota' => 15], $props['summary']);

            $this->assertCount(1, $props['days']);
            $day = $props['days'][0];
            $this->assertSame(['2027-06-12', 'Sabtu, 12 Juni 2027', 1, 15], [$day['date'], $day['day'], $day['filled'], $day['quota']]);
            $this->assertSame([
                'id' => $s, 'time' => '07.30–09.30 WIB', 'label' => 'Sesi 1', 'room' => 'Ruang Mawar', 'filled' => 1, 'quota' => 10, 'active' => true,
            ], $day['sessions'][0]);
            $this->assertFalse($day['sessions'][1]['active']);

            $this->assertSame([[
                'id'     => $holiday, 'date' => '2027-06-17', 'day' => 'Kamis, 17 Juni 2027', 'note' => 'Idul Adha',
                'delete' => site_url('admin/tes/kalender/libur/' . $holiday . '/hapus'),
            ]], $props['holidays']);
            $this->assertSame(['Idul Adha', 'Libur semester'], array_column($props['upcoming'], 'note'), 'from the month on');
            $this->assertSame(site_url('admin/tes/kalender/libur'), $props['links']['addHoliday']);
            $this->assertSame(site_url('admin/tes/sesi'), $props['links']['sessions']);
            $this->assertSame(site_url('admin/tes/sesi/tambah'), $props['links']['addSession']);
            $this->assertSame(['rangeMax' => 60, 'noteMax' => 100], $props['limits']);
            $this->assertSame(['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'], $props['t']['TesJadwal']['weekdaysShort']);
        });

        $this->assertInertia($this->actingAs($this->makeStaff('admin'))->get('admin/tes/kalender?bulan=bukan-bulan'), 'Tes/Kalender', function (array $props): void {
            $this->assertSame(date('Y-m'), $props['month'], 'an invalid month shows this month');
        });
    }

    public function testEmptyMonth(): void
    {
        $this->assertInertia($this->actingAs($this->makeStaff('admin'))->get('admin/tes/kalender?bulan=2027-02'), 'Tes/Kalender', function (array $props): void {
            $this->assertSame([], $props['days']);
            $this->assertSame([], $props['holidays']);
            $this->assertSame([], $props['upcoming']);
            $this->assertSame(['days' => 0, 'sessions' => 0, 'filled' => 0, 'quota' => 0], $props['summary']);
        });
    }

    public function testAddAndDeleteHoliday(): void
    {
        $admin = $this->makeStaff('admin');

        $result = $this->actingAs($admin)->post('admin/tes/kalender/libur', ['date' => '2027-06-17', 'note' => 'Idul Adha']);
        $result->assertRedirectTo(site_url('admin/tes/kalender') . '?bulan=2027-06');
        $result->assertSessionHas('message', 'Kamis, 17 Juni 2027 ditandai sebagai hari libur.');
        $holiday = model(TestHolidayModel::class)->where('date', '2027-06-17')->first();
        $this->assertSame('Idul Adha', $holiday['note']);
        $this->seeInDatabase('audit_logs', ['event' => 'created', 'subject_type' => 'test_holidays']);

        $this->resetTesVisitor();
        $this->actingAs($admin)->post('admin/tes/kalender/libur', ['date' => '2027-06-17', 'note' => 'Lagi'])->assertSessionHas('errors');
        $this->assertStringContainsString('sudah ditandai', session('errors')['date']);

        $this->resetTesVisitor();
        $this->actingAs($admin)->post('admin/tes/kalender/libur/' . $holiday['id'] . '/hapus')->assertSessionHas('message');
        $this->assertSame(0, model(TestHolidayModel::class)->countAllResults());
        $this->seeInDatabase('audit_logs', ['event' => 'purged', 'subject_type' => 'test_holidays']);

        $this->resetTesVisitor();
        $this->actingAs($admin)->post('admin/tes/kalender/libur/' . $holiday['id'] . '/hapus')->assertSessionHas('error');
    }

    public function testAddHolidayRange(): void
    {
        $admin = $this->makeStaff('admin');
        model(TestHolidayModel::class)->insert(['date' => '2027-06-29', 'note' => 'Sudah ada']);

        $result = $this->actingAs($admin)->post('admin/tes/kalender/libur', ['date' => '2027-06-28', 'date_to' => '2027-07-02', 'note' => 'Libur semester']);
        $result->assertRedirectTo(site_url('admin/tes/kalender') . '?bulan=2027-06');
        $result->assertSessionHas('message', '4 hari ditandai sebagai hari libur (Libur semester).');

        $notes = array_column(model(TestHolidayModel::class)->orderBy('date')->findAll(), 'note', 'date');
        $this->assertSame([
            '2027-06-28' => 'Libur semester', '2027-06-29' => 'Sudah ada', '2027-06-30' => 'Libur semester',
            '2027-07-01' => 'Libur semester', '2027-07-02' => 'Libur semester',
        ], $notes, 'an existing holiday stays as it is');
        $this->assertSame(1 + 4, db_connect()->table('audit_logs')->where(['event' => 'created', 'subject_type' => 'test_holidays'])->countAllResults(), 'one audit row per new date');
    }

    public function testInvalidHolidaysAreRefused(): void
    {
        $this->makeSession(['test_date' => '2027-06-14']);
        $admin = $this->makeStaff('admin');
        $cases = [
            'day with a session' => [['date' => '2027-06-14', 'note' => 'Rapat'], 'date', 'sudah ada 1 sesi tes'],
            'session in range'   => [['date' => '2027-06-13', 'date_to' => '2027-06-15', 'note' => 'Rapat'], 'date', 'Senin, 14 Juni 2027'],
            'bad date'           => [['date' => 'besok', 'note' => 'Rapat'], 'date', 'Tanggal'],
            'end before start'   => [['date' => '2027-06-20', 'date_to' => '2027-06-19', 'note' => 'Rapat'], 'date_to', 'setelah tanggal awal'],
            'range too long'     => [['date' => '2027-06-01', 'date_to' => '2027-08-15', 'note' => 'Rapat'], 'date_to', '60 hari'],
            'name missing'       => [['date' => '2027-06-20', 'note' => ' '], 'note', 'nama hari libur'],
        ];

        foreach ($cases as $name => [$post, $field, $message]) {
            $this->resetTesVisitor();
            $this->actingAs($admin)->post('admin/tes/kalender/libur', $post)->assertSessionHas('errors');
            $this->assertStringContainsString($message, session('errors')[$field] ?? '', $name);
        }

        $this->assertSame(0, model(TestHolidayModel::class)->countAllResults());

        model(TestHolidayModel::class)->insert(['date' => '2027-06-21', 'note' => 'Ada']);
        model(TestHolidayModel::class)->insert(['date' => '2027-06-22', 'note' => 'Ada']);
        $this->resetTesVisitor();
        $this->actingAs($admin)->post('admin/tes/kalender/libur', ['date' => '2027-06-21', 'date_to' => '2027-06-22', 'note' => 'Lagi'])->assertSessionHas('errors');
        $this->assertStringContainsString('Semua tanggal ini', session('errors')['date']);
    }
}
