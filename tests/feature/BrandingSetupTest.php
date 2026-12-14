<?php

declare(strict_types=1);

use App\Commands\Branding;
use App\Libraries\Branding\SetupLoader;
use CodeIgniter\CLI\Commands;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\StreamFilterTrait;
use Modules\Berkas\Database\Seeds\InstallSeeder;
use Modules\Berkas\Models\DocumentTypeModel;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Pendaftaran\Models\ClassStatementModel;
use Modules\Pendaftaran\Models\ClassTypeModel;
use Modules\Pendaftaran\Models\RegistrationWaveModel;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Database\FastDatabase;

/**
 * The school's setup from a client pack (setup.json, spmb:branding): classes and statements (D-115,
 * D-116), number format (D-117), document kinds (D-118) and waves with times (D-121). Added only when
 * missing, staff changes kept, a bad file refused without partial writes.
 *
 * The command runs directly, not through command(): see BerkasContohBrandingTest.
 *
 * @internal
 */
final class BrandingSetupTest extends CIUnitTestCase
{
    use FastDatabase;
    use StreamFilterTrait;

    private const CLIENT_SETUP = ROOTPATH . 'clients/smp-nu-al-maruf-kudus/setup.json';

    protected $namespace;
    protected $refresh = true;
    private string $client;

    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
        $this->resetServices();
        (new InstallSeeder(config('Database')))->run();

        $this->client = sys_get_temp_dir() . '/spmb-setup-' . bin2hex(random_bytes(6));
        mkdir($this->client . '/branding', 0o777, true);
        file_put_contents($this->client . '/branding/branding.json', '{"settings": {}}');
    }

    protected function tearDown(): void
    {
        foreach (glob($this->client . '/{,branding/}*.json', GLOB_BRACE) ?: [] as $file) {
            unlink($file);
        }

        @rmdir($this->client . '/branding');
        @rmdir($this->client);
        setting()->forget('Pendaftaran.numberFormat');
        setting()->forget('Pendaftaran.numberScope');
        parent::tearDown();
    }

    public function testLoadsTheSetupIntoAnEmptyInstall(): void
    {
        $this->assertSame(EXIT_SUCCESS, $this->branding(self::sample()));

        $tahfidz = model(ClassTypeModel::class)->byCode(2);
        $this->assertSame(['Kelas Tahfidz', "Qur'an memorisation class", '1'], [$tahfidz['name'], $tahfidz['name_en'], (string) $tahfidz['is_active']]);
        $statements = array_column(model(ClassStatementModel::class)->forClass((int) $tahfidz['id']), 'code');
        $this->assertSame(['data_benar', 'siap_mondok'], $statements);
        $this->assertSame(['data_benar'], array_column(model(ClassStatementModel::class)->forClass((int) model(ClassTypeModel::class)->byCode(1)['id']), 'code'));

        $this->assertSame('{YY}{G}{K}{NNN}', setting('Pendaftaran.numberFormat'));

        $rapor = $this->type('rapor-skl');
        $this->assertSame(['0', 'reregistration'], [(string) $rapor['may_follow'], $rapor['due_self']]);

        $waves = model(RegistrationWaveModel::class)->forYear($this->yearId());
        $this->assertSame([1, 2], array_map('intval', array_column($waves, 'number')));
        $this->assertSame(['2027-01-01 00:00:00', '2027-02-28 23:59:59'], [$waves[0]['opens_at'], $waves[0]['closes_at']]);
        $this->assertSame(['close', '120'], [$waves[0]['quota_mode'], (string) $waves[0]['quota']]);
        $this->assertSame('1', (string) $waves[1]['test_schedule_pending']);

        // Changes go through the audit log like the settings pages.
        $this->seeInDatabase('audit_logs', ['subject_type' => 'class_types', 'subject_id' => (string) $tahfidz['id']]);
        $this->seeInDatabase('audit_logs', ['event' => 'settings_updated', 'subject_type' => 'settings', 'subject_id' => 'Pendaftaran']);

        $output = $this->getStreamFilterBuffer();
        $this->assertStringContainsString('Kelas 2 (Kelas Tahfidz): ditambahkan.', $output);
        $this->assertStringContainsString('Kelas 1 (Kelas Reguler): sudah ada, tidak diubah.', $output);
        $this->assertStringContainsString('Berkas ktp-ayah: tidak ada di instalasi ini, dilewati.', $output);
        $this->assertStringContainsString('Setup dimuat:', $output);
    }

    public function testSecondRunChangesNothing(): void
    {
        $this->branding(self::sample());
        $before = $this->snapshot();

        $this->assertSame(EXIT_SUCCESS, $this->branding(self::sample()));

        $this->assertSame($before, $this->snapshot());
        $this->assertStringContainsString('Kelas 2 (Kelas Tahfidz): sudah ada, tidak diubah.', $this->getStreamFilterBuffer());
    }

    public function testRowsAndSettingsStaffChangedAreKept(): void
    {
        // Staff changed these before the pack is loaded.
        setting('Pendaftaran.numberFormat', 'SPMB-{YEAR}-{0000}');
        model(DocumentTypeModel::class)->update((int) $this->type('rapor-skl')['id'], ['may_follow' => 1, 'due_self' => 'registration']);
        $this->branding(self::sample());

        // ... and these after it.
        $classes = model(ClassTypeModel::class);
        $classes->update((int) $classes->byCode(2)['id'], ['name' => 'Kelas Tahfidzul Quran']);
        $wave = model(RegistrationWaveModel::class)->where('number', 1)->first();
        model(RegistrationWaveModel::class)->update((int) $wave['id'], ['closes_at' => '2027-02-20 15:00:59']);
        $this->branding(self::sample());

        $this->assertSame('SPMB-{YEAR}-{0000}', setting('Pendaftaran.numberFormat'));
        $this->assertSame(['1', 'registration'], [(string) $this->type('rapor-skl')['may_follow'], $this->type('rapor-skl')['due_self']]);
        $this->assertSame('Kelas Tahfidzul Quran', $classes->byCode(2)['name']);
        $this->assertSame('2027-02-20 15:00:59', model(RegistrationWaveModel::class)->find($wave['id'])['closes_at']);
        $this->assertStringContainsString('Format nomor pendaftaran: sudah ada, tidak diubah.', $this->getStreamFilterBuffer());
    }

    public function testADeletedClassIsNotBroughtBack(): void
    {
        $this->branding(self::sample());
        $classes = model(ClassTypeModel::class);
        $classes->delete((int) $classes->byCode(2)['id']);

        $this->branding(self::sample());

        $this->assertNull($classes->byCode(2));
    }

    public function testPerbaruiSetupTakesTheFilesValues(): void
    {
        $this->branding(self::sample());
        $classes    = model(ClassTypeModel::class);
        $statements = model(ClassStatementModel::class);
        $classes->update((int) $classes->byCode(2)['id'], ['name' => 'Kelas Tahfidzul Quran']);
        setting('Pendaftaran.numberFormat', 'SPMB-{YEAR}-{0000}');
        $setup                                        = self::sample();
        $setup['classes'][0]['statements'][0]['text'] = 'Saya siap tinggal di pondok.';

        $this->assertSame(EXIT_SUCCESS, $this->branding($setup, ['perbarui-setup' => null]));

        $this->assertSame('Kelas Tahfidz', $classes->byCode(2)['name']);
        $this->assertSame('{YY}{G}{K}{NNN}', setting('Pendaftaran.numberFormat'));
        $statement = $statements->where('code', 'siap_mondok')->first();
        $this->assertSame(['Saya siap tinggal di pondok.', '2'], [$statement['text'], (string) $statement['version']]);
        $this->assertStringContainsString('Kelas 2 (Kelas Tahfidz): diperbarui.', $this->getStreamFilterBuffer());
    }

    public function testAProblemFoundWhileWritingUndoesEverything(): void
    {
        $setup                                      = self::sample();
        $setup['waves']['2027/2028'][1]['opens_at'] = '2027-02-01 08:00';
        $before                                     = $this->snapshot();

        $this->assertSame(EXIT_ERROR, $this->branding($setup));

        $this->assertSame($before, $this->snapshot());
        $this->assertNull(model(ClassTypeModel::class)->byCode(2));
        $this->assertSame('PMB-{YEAR}-{0000}', setting('Pendaftaran.numberFormat'));
        $output = $this->getStreamFilterBuffer();
        $this->assertStringContainsString('setup.json ditolak: Gelombang 2 (2027/2028): Waktunya bertabrakan dengan Gelombang 1.', $output);
        $this->assertStringContainsString('Tidak ada yang diubah.', $output);
    }

    /**
     * @param callable(array<string, mixed>): array<string, mixed> $break
     */
    #[DataProvider('provideABadFileIsRefusedAsAWhole')]
    public function testABadFileIsRefusedAsAWhole(callable $break, string $message): void
    {
        $before = $this->snapshot();

        $this->assertSame(EXIT_ERROR, $this->branding($break(self::sample())));

        $this->assertSame($before, $this->snapshot());
        $this->assertSame('PMB-{YEAR}-{0000}', setting('Pendaftaran.numberFormat'));
        $this->assertStringContainsString($message, $this->getStreamFilterBuffer());
    }

    /**
     * @return iterable<string, array{0: callable(array<string, mixed>): array<string, mixed>, 1: string}>
     */
    public static function provideABadFileIsRefusedAsAWhole(): iterable
    {
        yield 'unknown key' => [static function (array $s): array {
            $s['classes'][0]['nama'] = 'x';

            return $s;
        }, 'kolom "nama" tidak dikenal'];

        yield 'class code out of range' => [static function (array $s): array {
            $s['classes'][0]['code'] = 12;

            return $s;
        }, 'code harus bilangan bulat 0 sampai 9'];

        yield 'bad number format' => [static function (array $s): array {
            $s['registration']['numberFormat'] = '{YY}{G}';

            return $s;
        }, 'bukan format nomor yang valid'];

        yield 'paper type in the form' => [static function (array $s): array {
            $s['documentTypes'][0]['in_form'] = true;

            return $s;
        }, 'berkas kertas (paper) tidak bisa diminta di formulir'];

        yield 'wave time without hour' => [static function (array $s): array {
            $s['waves']['2027/2028'][0]['opens_at'] = '2027-01-01';

            return $s;
        }, 'harus tanggal dan jam'];

        yield 'unknown academic year' => [static function (array $s): array {
            $s['waves']['2030/2031'] = $s['waves']['2027/2028'];

            return $s;
        }, 'tahun ajaran 2030/2031 belum ada'];
    }

    public function testInvalidJsonIsRefused(): void
    {
        file_put_contents($this->client . '/setup.json', '{"classes": [');

        $this->assertSame(EXIT_ERROR, $this->runCommand());
        $this->assertStringContainsString('setup.json ditolak: isinya bukan JSON yang valid.', $this->getStreamFilterBuffer());
    }

    public function testTheFirstClientsFileLoads(): void
    {
        $data   = json_decode((string) file_get_contents(self::CLIENT_SETUP), true, 512, JSON_THROW_ON_ERROR);
        $loader = new SetupLoader();

        $loader->load($data);

        $this->assertSame('Kelas Tahfidz', model(ClassTypeModel::class)->byCode(2)['name']);
        $this->assertNotNull(model(ClassStatementModel::class)->where('code', 'siap_mondok')->first());
        $this->assertSame('{YY}{G}{K}{NNN}', setting('Pendaftaran.numberFormat'));
        $waves = model(RegistrationWaveModel::class)->forYear($this->yearId());
        $this->assertSame([1, 2, 3], array_map('intval', array_column($waves, 'number')));
        $this->assertSame('2027-01-01 00:00:00', $waves[0]['opens_at']);
        $this->assertSame('1', (string) $waves[2]['test_schedule_pending']);
        // Added: class 2, its statement, three waves. The install defaults already match D-118, so the five
        // document types and the counter scope are "sudah sesuai"; class 1 and data_benar exist.
        $this->assertSame([5, 1, 2, 6, 0], array_values($loader->counts()));
    }

    /**
     * A small setup for the tests (the client file is checked on its own).
     *
     * @return array<string, mixed>
     */
    private static function sample(): array
    {
        return [
            '_catatan' => 'test',
            'classes'  => [
                [
                    'code'        => 2, 'name' => 'Kelas Tahfidz', 'name_en' => "Qur'an memorisation class", 'name_ar' => 'فصل تحفيظ القرآن',
                    'description' => 'Program hafalan.', 'is_active' => true, 'sort_order' => 2,
                    'statements'  => [['code' => 'siap_mondok', 'text' => 'Saya siap dan bersedia untuk mondok.', 'text_en' => 'Ready to board.', 'is_required' => true]],
                ],
                ['code' => 1, 'name' => 'Kelas Reguler'],
            ],
            'statements'    => [['code' => 'data_benar', 'text' => 'Saya menyatakan bahwa data yang saya isikan benar.']],
            'registration'  => ['numberFormat' => '{YY}{G}{K}{NNN}', 'numberScope' => 'year'],
            'documentTypes' => [
                ['code' => 'kk', 'kind' => 'paper', 'in_form' => false, 'due_self' => 'reregistration'],
                ['code' => 'rapor-skl', 'may_follow' => false, 'due_self' => 'reregistration'],
                ['code' => 'ktp-ayah', 'kind' => 'paper'],
            ],
            'waves' => [
                '2027/2028' => [
                    ['number' => 1, 'opens_at' => '2027-01-01 00:00', 'closes_at' => '2027-02-28 23:59', 'quota' => 120, 'quota_mode' => 'close'],
                    ['number' => 2, 'name' => 'Gelombang 2', 'opens_at' => '2027-03-24 00:00', 'closes_at' => '2027-04-30 23:59', 'test_schedule_pending' => true],
                ],
            ],
        ];
    }

    /**
     * @param array<string, mixed>       $setup
     * @param array<string, string|null> $options
     */
    private function branding(array $setup, array $options = []): int
    {
        file_put_contents($this->client . '/setup.json', json_encode($setup, JSON_UNESCAPED_UNICODE));

        return $this->runCommand($options);
    }

    /**
     * @param array<string, string|null> $options
     */
    private function runCommand(array $options = []): int
    {
        $commands = new class (service('logger')) extends Commands {
            public function __construct($logger)
            {
                // No command discovery: only Branding runs.
                $this->logger = $logger;
            }
        };

        return (int) (new Branding(service('logger'), $commands))->run([$this->client . '/branding'] + $options);
    }

    /**
     * The setup tables, settings and audit log without timestamps.
     *
     * @return array<string, mixed>
     */
    private function snapshot(): array
    {
        $db   = db_connect();
        $rows = [];

        foreach (['class_types', 'class_statements', 'registration_waves', 'document_types', 'audit_logs'] as $table) {
            $rows[$table] = array_map(static function (array $row): array {
                unset($row['created_at'], $row['updated_at']);

                return $row;
            }, $db->table($table)->orderBy('id')->get()->getResultArray());
        }

        $rows['settings'] = [setting('Pendaftaran.numberFormat'), setting('Pendaftaran.numberScope')];

        return $rows;
    }

    private function yearId(): int
    {
        return (int) model(AcademicYearModel::class)->byCode('2027/2028')['id'];
    }

    /**
     * @return array<string, mixed>
     */
    private function type(string $code): array
    {
        return model(DocumentTypeModel::class, false)->where('code', $code)->first();
    }
}
