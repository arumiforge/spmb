<?php

declare(strict_types=1);

use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Modules\Pendaftaran\Libraries\FormFields;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Pendaftaran\RegistrationFixtures;
use Tests\Support\ViewerAccounts;

/**
 * Pengaturan → Formulir dan Nomor (React page Pendaftaran/Pengaturan/Pendaftaran, overhaul stage 4):
 * online switch, number format and scope (D-117), field modes (D-037, D-120).
 *
 * @internal
 */
final class PengaturanPendaftaranTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;
    use RegistrationFixtures;
    use ViewerAccounts;

    private const SETTINGS = ['onlineOpen', 'numberFormat', 'numberScope', 'formFields', 'requiredFields', 'hiddenFields', 'staffOnlyFields'];

    protected $namespace;
    protected $refresh = true;

    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        foreach (self::SETTINGS as $key) {
            setting()->forget('Pendaftaran.' . $key);
        }

        parent::tearDown();
    }

    /**
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    private function input(array $overrides = []): array
    {
        return $overrides + [
            'onlineOpen'   => '1',
            'numberFormat' => '{YY}{G}{K}{NNN}',
            'numberScope'  => 'year',
            'fields'       => (new FormFields([]))->configurableMap(),
        ];
    }

    public function testPermissions(): void
    {
        $this->get('admin/pengaturan/pendaftaran')->assertRedirectTo(site_url('masuk'));
        $this->post('admin/pengaturan/pendaftaran', $this->input())->assertRedirectTo(site_url('masuk'));

        $panitia = $this->makeStaff('panitia');
        $this->actingAs($panitia)->get('admin/pengaturan/pendaftaran')->assertRedirectTo(site_url('admin/akses-ditolak'));
        $this->actingAs($panitia)->post('admin/pengaturan/pendaftaran', $this->input())->assertRedirectTo(site_url('admin/akses-ditolak'));
        $this->assertSame('PMB-{YEAR}-{0000}', setting('Pendaftaran.numberFormat'));

        $this->assertInertia($this->actingAs($this->viewer('atur4', ['pengaturan.pendaftaran']))->get('admin/pengaturan/pendaftaran'), 'Pendaftaran/Pengaturan/Pendaftaran');
    }

    public function testShowsValuesFieldsAndUsage(): void
    {
        $this->makeRegistration();
        db_connect()->table('registration_counters')->insert(['scope' => 'year:' . $this->currentYearId(), 'last_number' => 9000, 'updated_at' => date('Y-m-d H:i:s')]);

        $this->assertInertia($this->actingAs($this->makeStaff('admin'))->get('admin/pengaturan/pendaftaran'), 'Pendaftaran/Pengaturan/Pendaftaran', function (array $props): void {
            $this->assertSame('PMB-{YEAR}-{0000}', $props['values']['numberFormat']);
            $this->assertSame('year', $props['values']['numberScope']);
            $this->assertTrue($props['values']['onlineOpen']);
            $this->assertSame('required', $props['values']['fields']['contact_phone_owner']);
            $this->assertSame('required', $props['values']['fields']['nisn'], 'default list: NISN required');
            $this->assertArrayNotHasKey('full_name', $props['values']['fields']);

            $byKey = array_column($props['fields'], null, 'key');
            $this->assertTrue($byKey['full_name']['core']);
            $this->assertSame([], $byKey['full_name']['modes']);
            $this->assertSame('RT', $byKey['rt']['label']);
            $this->assertArrayNotHasKey('father_occupation', $byKey, 'D-126');
            $this->assertArrayNotHasKey('origin_school_npsn', $byKey);

            $this->assertSame(['used' => 9000, 'max' => 9999, 'warning' => true, 'full' => false], array_intersect_key($props['usage'], array_flip(['used', 'max', 'warning', 'full'])));
            $this->assertSame(['year' => '2027/2028', 'wave' => 1, 'class' => 1], $props['sample']);
            $this->assertArrayHasKey('registrationSettings', $props['t']['Pendaftaran']);
        });
    }

    public function testSavesSettingsAndFieldModesWithAudit(): void
    {
        $fields = ['nik' => 'required', 'kk_number' => 'hidden', 'father_nik' => 'staff', 'contact_phone_owner' => 'optional'] + (new FormFields([]))->configurableMap();

        $result = $this->actingAs($this->makeStaff('admin'))->post('admin/pengaturan/pendaftaran', $this->input(['onlineOpen' => '0', 'numberScope' => 'never', 'fields' => $fields]));
        $result->assertRedirectTo(site_url('admin/pengaturan/pendaftaran'));
        $result->assertSessionHas('message', lang('Pendaftaran.registrationSettings.saved'));

        $this->assertFalse(setting('Pendaftaran.onlineOpen'));
        $this->assertSame('{YY}{G}{K}{NNN}', setting('Pendaftaran.numberFormat'));
        $this->assertSame('never', setting('Pendaftaran.numberScope'));

        $modes = new FormFields();
        $this->assertSame('required', $modes->mode('nik'));
        $this->assertSame('hidden', $modes->mode('kk_number'));
        $this->assertSame('staff', $modes->mode('father_nik'));
        $this->assertSame('optional', $modes->mode('contact_phone_owner'));
        $this->assertSame('required', $modes->mode('full_name'));

        $this->seeInDatabase('audit_logs', ['event' => 'settings_updated', 'subject_type' => 'settings', 'subject_id' => 'Pendaftaran']);
        $audit = db_connect()->table('audit_logs')->where('event', 'settings_updated')->get()->getRowArray();
        $this->assertArrayHasKey('numberFormat', json_decode((string) $audit['new_values'], true));
    }

    public function testRefusesAWrongFormatScopeAndFieldModes(): void
    {
        $admin = $this->makeStaff('admin');

        $this->actingAs($admin)->post('admin/pengaturan/pendaftaran', $this->input(['numberFormat' => '{G}{G}{NNN}']));
        $this->assertSame(lang('Pendaftaran.registrationSettings.numberFormatInvalid'), session('errors')['numberFormat']);

        $this->actingAs($admin)->post('admin/pengaturan/pendaftaran', $this->input(['numberScope' => 'month']));
        $this->assertArrayHasKey('numberScope', session('errors'));

        $fields = ['father_name' => 'hidden', 'mother_name' => 'staff', 'guardian_name' => 'hidden', 'nik' => 'maybe'] + (new FormFields([]))->configurableMap();
        $this->actingAs($admin)->post('admin/pengaturan/pendaftaran', $this->input(['fields' => $fields]));
        $errors = session('errors');
        $this->assertSame(lang('Pendaftaran.registrationSettings.parentNameNeeded'), $errors['fields.father_name']);
        $this->assertArrayHasKey('fields.nik', $errors);

        $this->assertSame('PMB-{YEAR}-{0000}', setting('Pendaftaran.numberFormat'));
        $this->assertSame(0, db_connect()->table('audit_logs')->where('event', 'settings_updated')->countAllResults());
    }

    public function testOlderListsCarryOverUntilSaved(): void
    {
        setting('Pendaftaran.requiredFields', ['nik']);
        setting('Pendaftaran.hiddenFields', ['religion']);

        $fields = new FormFields();
        $this->assertSame('required', $fields->mode('nik'));
        $this->assertSame('hidden', $fields->mode('religion'));
        $this->assertSame('optional', $fields->mode('nisn'), 'the old lists knew NISN and did not require it');

        $this->actingAs($this->makeStaff('admin'))->post('admin/pengaturan/pendaftaran', $this->input(['fields' => $fields->configurableMap()]));
        $this->assertSame($fields->configurableMap(), setting('Pendaftaran.formFields'));

        setting('Pendaftaran.formFields', ['nik' => 'hidden']);
        $this->assertSame('hidden', (new FormFields())->mode('nik'));
        $this->assertSame('required', (new FormFields())->mode('nisn'), 'new map: registry default');
    }
}
