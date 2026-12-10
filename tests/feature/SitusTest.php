<?php

declare(strict_types=1);

use App\Libraries\ModuleRegistry;
use CodeIgniter\I18n\Time;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;
use Modules\Berkas\Models\DocumentTypeModel;
use Modules\Situs\Services\WaveSchedule;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Tes\TesFixtures;

/**
 * Public information pages /persyaratan and /jadwal (FR-WEB-01, FR-WEB-02, overhaul stage 7): the React pages
 * `Situs/Persyaratan` and `Situs/Jadwal` and their props. What the pages draw from these props is tested in
 * app/Modules/Situs/Pages/Persyaratan.test.tsx and Jadwal.test.tsx.
 *
 * @internal
 */
final class SitusTest extends CIUnitTestCase
{
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;
    use TesFixtures;

    protected $namespace;
    protected $refresh = true;

    protected function setUp(): void
    {
        parent::setUp();
        Time::setTestNow('2027-01-10 09:00:00', 'Asia/Jakarta');
        service('routes')->loadRoutes();
    }

    protected function tearDown(): void
    {
        Time::setTestNow();
        setting()->forget('Pendaftaran.onlineOpen');
        setting()->forget('Pendaftaran.academicYear');
        Services::resetSingle('modules');
        Services::resetSingle('routes');
        Services::resetSingle('router');
        parent::tearDown();
    }

    /**
     * @param list<string> $disabled
     */
    private function disable(array $disabled): void
    {
        Services::injectMock('modules', new ModuleRegistry(APPPATH . 'Modules', config('Features')->core, $disabled));
        Services::resetSingle('routes');
        Services::resetSingle('router');
    }

    /**
     * Props of an information page.
     *
     * @return array<string, mixed>
     */
    private function page(string $path, string $component): array
    {
        $props = [];
        $this->assertInertia($this->get($path), $component, static function (array $p) use (&$props): void {
            $props = $p;
        });

        return $props;
    }

    private function seedDocuments(): void
    {
        $types = model(DocumentTypeModel::class);
        $types->insert(['code' => 'kk', 'name' => 'Kartu Keluarga', 'is_required' => 1, 'max_size_kb' => 2048, 'extensions' => 'jpg,jpeg,png,pdf', 'sort_order' => 1]);
        $types->insert(['code' => 'rapor', 'name' => 'Rapor Kelas 6', 'is_required' => 1, 'may_follow' => 1, 'max_size_kb' => 512, 'extensions' => 'pdf', 'sort_order' => 2]);
        $types->insert(['code' => 'lama', 'name' => 'Berkas Lama', 'is_active' => 0, 'sort_order' => 3]);
    }

    public function testRequirementsListActiveDocumentsAndSteps(): void
    {
        $this->seedDocuments();

        $props = $this->page('persyaratan', 'Situs/Persyaratan');

        $this->assertSame('Persyaratan Pendaftaran', $props['t']['SitusPublik']['persyaratan']['title']);
        $this->assertSame('2027/2028', $props['academicYear']);
        // Active types only, in their order.
        $this->assertSame(['Kartu Keluarga', 'Rapor Kelas 6'], array_column($props['documents'], 'name'));
        [$kk, $rapor] = $props['documents'];
        $this->assertSame('upload', $kk['kind']);
        $this->assertTrue($kk['required']);
        $this->assertSame('2 MB', $kk['maxSize']);
        $this->assertSame('JPG, PNG ' . lang('Berkas.or') . ' PDF', $kk['formats']);
        $this->assertFalse($kk['mayFollow']);
        $this->assertTrue($rapor['mayFollow']);
        $this->assertSame('PDF', $rapor['formats']);
        $this->assertSame('512 KB', $rapor['maxSize']);
        // The steps: upload with Berkas, card with Kartu.
        $this->assertTrue($props['berkasOn']);
        $this->assertTrue($props['kartuOn']);
        $this->assertSame('Unduh dan cetak kartu pendaftaran.', $props['t']['SitusPublik']['persyaratan']['steps']['card']);
        $this->assertSame(site_url('jadwal'), $props['links']['schedule']);
    }

    public function testPaperOriginalsAndTemplates(): void
    {
        model(DocumentTypeModel::class)->insert(['code' => 'akta', 'name' => 'Akta Kelahiran', 'kind' => 'paper', 'is_required' => 0, 'due_self' => 'reregistration', 'sort_order' => 1]);
        model(DocumentTypeModel::class)->insert(['code' => 'foto', 'name' => 'Pas Foto', 'in_form' => 0, 'max_size_kb' => 1024, 'extensions' => 'jpg', 'sort_order' => 2]);

        [$akta, $foto] = $this->page('persyaratan', 'Situs/Persyaratan')['documents'];

        $this->assertSame('paper', $akta['kind']);
        $this->assertFalse($akta['required']);
        $this->assertSame('reregistration', $akta['due']);
        $this->assertNull($akta['formats']);
        $this->assertNull($akta['maxSize']);
        $this->assertFalse($foto['inForm']);
        $this->assertSame('1 MB', $foto['maxSize']);
        // No example file was uploaded, so none is offered.
        $this->assertNull($foto['template']);
    }

    public function testRequirementsWithoutBerkasModule(): void
    {
        $this->seedDocuments();
        $this->disable(['Berkas']);

        $props = $this->page('persyaratan', 'Situs/Persyaratan');

        $this->assertSame([], $props['documents']);
        $this->assertFalse($props['berkasOn']);
        $this->assertSame('Daftar berkas belum diumumkan', $props['t']['SitusPublik']['persyaratan']['emptyTitle']);
        $this->assertStringNotContainsString('Kartu Keluarga', (string) $this->get('persyaratan')->getBody());
    }

    public function testRequirementsWithoutDocumentTypes(): void
    {
        $props = $this->page('persyaratan', 'Situs/Persyaratan');

        $this->assertSame([], $props['documents']);
        $this->assertTrue($props['berkasOn']);
    }

    public function testScheduleWithoutWaves(): void
    {
        $props = $this->page('jadwal', 'Situs/Jadwal');

        $this->assertSame([], $props['waves']);
        $this->assertSame('Jadwal belum diumumkan', $props['t']['SitusPublik']['waves']['emptyTitle']);
    }

    public function testScheduleShowsWavesOfTheCurrentYear(): void
    {
        $this->makeWave(['name' => 'Gelombang Awal', 'starts_on' => '2026-11-01', 'ends_on' => '2026-12-31']);
        $this->makeWave(['name' => 'Gelombang Utama', 'starts_on' => '2027-01-04', 'ends_on' => '2027-02-27', 'quota' => 120]);
        $this->makeWave(['name' => 'Gelombang Akhir', 'starts_on' => '2027-03-01', 'ends_on' => '2027-04-15']);
        $this->makeWave(['name' => 'Gelombang Nonaktif', 'is_active' => 0]);
        $this->makeWave(['name' => 'Gelombang Tahun Lalu', 'academic_year' => '2026/2027']);

        $props = $this->page('jadwal', 'Situs/Jadwal');

        $this->assertSame(['Gelombang Awal', 'Gelombang Utama', 'Gelombang Akhir'], array_column($props['waves'], 'name'));
        $utama = $props['waves'][1];
        $this->assertSame('120', $utama['quota']);
        $this->assertSame('4 Januari 2027, 00.00 WIB', $utama['opens']);
        $this->assertSame('27 Februari 2027, 23.59 WIB', $utama['closes']);
        $this->assertNull($props['waves'][0]['quota']);
        $this->assertSame(['state' => 'open', 'text' => 'Gelombang Utama sedang dibuka sampai 27 Februari 2027.'], $props['banner']);
        $this->assertSame(site_url('daftar'), $props['links']['register']);
        $this->assertSame('{0} murid', $props['t']['SitusPublik']['waves']['quotaValue']);
    }

    public function testWaveStatusesFollowTheClock(): void
    {
        // WaveResolver reads the real clock (D-121), so these waves are placed around it.
        Time::setTestNow();
        $now = new DateTimeImmutable('now');
        $at  = static fn (string $modify): string => $now->modify($modify)->format('Y-m-d H:i:s');

        $this->makeWave(['name' => 'Selesai', 'opens_at' => $at('-60 days'), 'closes_at' => $at('-40 days')]);
        $this->makeWave(['name' => 'Ditutup', 'opens_at' => $at('-30 days'), 'closes_at' => $at('-2 days'), 'announcement_at' => $at('+5 days')]);
        $this->makeWave(['name' => 'Aktif', 'opens_at' => $at('-1 day'), 'closes_at' => $at('+20 days')]);
        $this->makeWave(['name' => 'Belum', 'opens_at' => $at('+30 days'), 'closes_at' => $at('+60 days')]);

        $waves = array_column($this->page('jadwal', 'Situs/Jadwal')['waves'], 'status', 'name');

        $this->assertSame(['Selesai' => 'selesai', 'Ditutup' => 'ditutup', 'Aktif' => 'aktif', 'Belum' => 'belum_dibuka'], $waves);
    }

    public function testTestDatesOrAkanDiinformasikan(): void
    {
        $planned = $this->makeWave(['name' => 'Gelombang 1', 'starts_on' => '2027-01-04', 'ends_on' => '2027-02-27', 'announcement_at' => '2027-03-13 08:00:00', 'reregistration_starts_at' => '2027-03-15', 'reregistration_ends_at' => '2027-03-20']);
        $this->makeSession(['wave_id' => $planned, 'test_date' => '2027-03-06']);
        $this->makeSession(['wave_id' => $planned, 'test_date' => '2027-03-07']);
        $pending = $this->makeWave(['name' => 'Gelombang 2', 'starts_on' => '2027-03-01', 'ends_on' => '2027-04-15', 'test_schedule_pending' => 1]);
        $this->makeSession(['wave_id' => $pending, 'test_date' => '2027-05-01']);
        $this->makeWave(['name' => 'Gelombang 3', 'starts_on' => '2027-05-01', 'ends_on' => '2027-05-31']);

        $props                    = $this->page('jadwal', 'Situs/Jadwal');
        [$first, $second, $third] = $props['waves'];

        $this->assertSame('6 Maret 2027 – 7 Maret 2027', $first['test']);
        $this->assertSame('13 Maret 2027, 08.00 WIB', $first['announcement']);
        $this->assertSame('15 Maret 2027 – 20 Maret 2027', $first['reregistration']);
        // D-121: a wave marked "akan diinformasikan", or one with no session yet, has no test date.
        $this->assertNull($second['test']);
        $this->assertNull($third['test']);
        $this->assertNull($third['announcement']);
        $this->assertNull($third['reregistration']);
        $this->assertSame('Akan diinformasikan', $props['t']['SitusPublik']['waves']['notYet']);
        $this->assertStringStartsWith('Akan diinformasikan', $props['t']['SitusPublik']['waves']['testPending']);

        // Without the Tes module no test date is shown at all.
        $this->disable(['Tes']);
        $this->assertNull($this->page('jadwal', 'Situs/Jadwal')['waves'][0]['test']);
    }

    public function testWaveDescriptionKeepsItsLineBreaks(): void
    {
        $this->makeWave(['name' => 'Gelombang Utama', 'starts_on' => '2027-01-04', 'ends_on' => '2027-02-27', 'description' => "Baris pertama.\nBaris kedua."]);
        $this->makeWave(['name' => 'Gelombang Akhir', 'starts_on' => '2027-03-01', 'ends_on' => '2027-04-15', 'description' => '  ']);

        $waves = $this->page('jadwal', 'Situs/Jadwal')['waves'];

        // Folded in the browser only when it is really long ("Lihat selengkapnya", D-088).
        $this->assertSame("Baris pertama.\nBaris kedua.", $waves[0]['description']);
        $this->assertNull($waves[1]['description']);
    }

    public function testScheduleWhenOnlineFormIsOff(): void
    {
        setting('Pendaftaran.onlineOpen', false);
        $this->makeWave(['name' => 'Gelombang Utama']);

        $props = $this->page('jadwal', 'Situs/Jadwal');

        $this->assertSame('offline', $props['banner']['state']);
        $this->assertStringContainsString('Pendaftaran online sedang ditutup', $props['banner']['text']);
        $this->assertNull($props['links']['register']);
    }

    public function testPagesAreGoneWithoutRegistrationModule(): void
    {
        $this->makeWave(['name' => 'Gelombang Utama']);
        // Situs requires Pendaftaran, so both are switched off together (D-147).
        $this->disable(['Pendaftaran']);

        $this->get('jadwal')->assertStatus(404);
        $this->get('persyaratan')->assertStatus(404);
    }

    public function testPagesSpeakEnglishAndArabic(): void
    {
        $this->makeWave(['name' => 'Gelombang Utama', 'starts_on' => '2027-01-04', 'ends_on' => '2027-02-27']);

        $en = $this->page('en/persyaratan', 'Situs/Persyaratan');
        $this->assertSame('en', $en['locale']);
        $this->assertSame('Admission requirements', $en['t']['SitusPublik']['persyaratan']['title']);
        $this->assertSame(base_url('en/jadwal'), $en['links']['schedule']);

        $ar = $this->page('ar/jadwal', 'Situs/Jadwal');
        $this->assertSame('rtl', $ar['dir']);
        $this->assertSame('جدول التسجيل', $ar['t']['SitusPublik']['jadwal']['title']);
        $this->assertSame('مفتوح الآن', $ar['t']['SitusPublik']['waves']['status']['aktif']);
        $this->assertStringContainsString('<html lang="ar" dir="rtl"', (string) $this->get('ar/jadwal')->getBody());

        $id = $this->page('jadwal', 'Situs/Jadwal');
        $this->assertSame('Jadwal Pendaftaran', $id['t']['SitusPublik']['jadwal']['title']);
    }

    public function testWaveSchedule(): void
    {
        $this->makeWave(['name' => 'G1', 'starts_on' => '2027-01-04', 'ends_on' => '2027-01-10']);
        $this->makeWave(['name' => 'G2', 'starts_on' => '2027-01-11', 'ends_on' => '2027-02-27']);

        $this->assertSame('G1', WaveSchedule::current('2027-01-10')['name']);
        $this->assertSame('G2', WaveSchedule::next('2027-01-10')['name']);
        $this->assertTrue(WaveSchedule::onlineOpen('2027-01-04'));
        $this->assertFalse(WaveSchedule::onlineOpen('2027-03-01'));
        $this->assertSame('upcoming', WaveSchedule::banner('2027-01-01')['state']);
        $this->assertSame('closed', WaveSchedule::banner('2027-03-01')['state']);

        setting('Pendaftaran.onlineOpen', false);
        $this->assertFalse(WaveSchedule::onlineOpen('2027-01-04'));
        $this->assertSame('offline', WaveSchedule::banner('2027-01-04')['state']);
    }
}
