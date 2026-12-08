<?php

declare(strict_types=1);

use App\Authentication\Actions\TotpAction;
use App\Models\UserModel;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Test\TestResponse;
use PragmaRX\Google2FA\Google2FA;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;

/**
 * Two-step verification screens: setup on the profile page, the login step,
 * role enforcement and the forced password change.
 *
 * @internal
 */
final class TwoFactorFlowTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;

    private const PASSWORD = 'Rahasia-Kuat-2027';

    protected $namespace;
    protected $refresh = true;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $users = model(UserModel::class, false);
        $users->save(new User(['username' => 'budi', 'email' => 'budi@example.test', 'password' => self::PASSWORD, 'full_name' => 'Budi Santoso']));
        $this->user = $users->findById($users->getInsertID());
        $this->user->addGroup('panitia');
        $this->user->activate();
    }

    protected function tearDown(): void
    {
        setting()->forget('TwoFactor.requiredRoles');
        parent::tearDown();
    }

    private function currentCode(): string
    {
        $setup = service('twoFactor')->pendingSetup((int) $this->user->id, 'budi@example.test');

        return (new Google2FA())->getCurrentOtp($setup['secret']);
    }

    /**
     * Turns 2FA on directly and returns [secret, recovery codes].
     *
     * @return array{0: string, 1: list<string>}
     */
    private function enableTwoFactor(): array
    {
        $twoFactor = service('twoFactor');
        $setup     = $twoFactor->beginSetup((int) $this->user->id, 'budi@example.test');
        $codes     = $twoFactor->confirmSetup((int) $this->user->id, (new Google2FA())->getCurrentOtp($setup['secret']));

        // Allow the current time step again, as if the setup happened a minute ago.
        $this->db->table('user_two_factor')->where('user_id', $this->user->id)->update(['last_used_timestep' => 0]);

        return [$setup['secret'], $codes];
    }

    public function testSetupPageShowsQrCodeAndManualKey(): void
    {
        $result = $this->actingAs($this->user)->get('admin/profil/verifikasi-dua-langkah');

        $this->assertInertia($result, 'Profil/DuaLangkah', function (array $props): void {
            $this->assertFalse($props['enabled']);
            $this->assertFalse($props['required']);
            $this->assertStringStartsWith('data:image/svg+xml;base64,', $props['qr']);
            $this->assertMatchesRegularExpression('/\A[A-Z2-7]{4}( [A-Z2-7]{1,4})+\z/', $props['secret']);
            $this->assertSame(site_url('admin/profil/verifikasi-dua-langkah/aktifkan'), $props['links']['enable']);
            $this->assertSame('Aktifkan', $props['t']['Akun']['tfEnable']);
            $this->assertSame('Profil Saya', $props['breadcrumbs'][1]['label']);
        });
    }

    public function testReloadingSetupKeepsTheSameKey(): void
    {
        $first  = service('twoFactor')->pendingSetup((int) $this->user->id, 'x');
        $second = service('twoFactor')->pendingSetup((int) $this->user->id, 'x');

        $this->assertSame($first['secret'], $second['secret']);
    }

    public function testCorrectCodeEnablesAndShowsRecoveryCodesOnce(): void
    {
        $code   = $this->currentCode();
        $result = $this->actingAs($this->user)->post('admin/profil/verifikasi-dua-langkah/aktifkan', ['code' => $code]);

        $result->assertRedirectTo(site_url('admin/profil/verifikasi-dua-langkah/kode-cadangan'));
        $this->assertTrue(service('twoFactor')->isEnabled((int) $this->user->id));

        $codes = $this->withSession()->get('admin/profil/verifikasi-dua-langkah/kode-cadangan');
        $this->assertInertia($codes, 'Profil/KodeCadangan', function (array $props): void {
            $this->assertSame('Simpan Kode Cadangan Anda', $props['title']);
            $this->assertCount(8, $props['codes']);
            $this->assertMatchesRegularExpression('/\A[A-Z2-9]{5}-[A-Z2-9]{5}\z/', $props['codes'][0]);
            $this->assertSame(site_url('admin/profil/verifikasi-dua-langkah'), $props['breadcrumbs'][2]['url']);
        });
        $this->assertStringContainsString('no-store', $codes->response()->getHeaderLine('Cache-Control'));

        $again = $this->withSession()->get('admin/profil/verifikasi-dua-langkah/kode-cadangan');
        $again->assertRedirectTo(site_url('admin/profil/verifikasi-dua-langkah'));
    }

    public function testWrongCodeDoesNotEnable(): void
    {
        $this->currentCode();
        $result = $this->actingAs($this->user)->post('admin/profil/verifikasi-dua-langkah/aktifkan', ['code' => '000000']);

        $result->assertRedirect();
        $result->assertSessionHas('errors');
        $this->assertFalse(service('twoFactor')->isEnabled((int) $this->user->id));
    }

    public function testLoginAsksForCodeWhenTwoFactorIsOn(): void
    {
        [$secret] = $this->enableTwoFactor();

        $login = $this->post('masuk', ['email' => 'budi@example.test', 'password' => self::PASSWORD]);
        $login->assertRedirectTo(site_url('verifikasi'));
        $this->assertFalse(auth()->loggedIn());

        $page = $this->withSession()->get('verifikasi');
        $this->assertInertia($page, 'App/Auth/TwoFactor', function (array $props): void {
            $this->assertFalse($props['expired']);
            $this->assertSame(site_url('verifikasi'), $props['action']);
            $this->assertSame('Verifikasi Dua Langkah', $props['t']['Akun']['verifyTitle']);
        });

        $verify = $this->withSession()->post('verifikasi', ['code' => (new Google2FA())->getCurrentOtp($secret)]);
        $verify->assertRedirect();
        $this->assertStringEndsWith('/admin', $verify->getRedirectUrl());
        $this->assertTrue(auth()->loggedIn());
    }

    public function testReactCodeStepLeavesInertiaForTheDashboard(): void
    {
        [$secret] = $this->enableTwoFactor();
        $this->post('masuk', ['email' => 'budi@example.test', 'password' => self::PASSWORD]);

        $wrong = $this->withSession()->withHeaders($this->inertiaHeaders())->post('verifikasi', ['code' => '000000']);
        $wrong->assertRedirectTo(site_url('verifikasi'));

        $page = $this->withSession()->withHeaders($this->inertiaHeaders())->get('verifikasi');
        $this->assertInertia($page, 'App/Auth/TwoFactor', function (array $props, array $page): void {
            $this->assertSame(lang('Akun.verifyWrongCode'), $page['flash']['error']);
        });

        $verify = $this->withSession()->withHeaders($this->inertiaHeaders())->post('verifikasi', ['code' => (new Google2FA())->getCurrentOtp($secret)]);
        $verify->assertStatus(409);
        $this->assertStringEndsWith('/admin', $verify->response()->getHeaderLine('X-Inertia-Location'));
        $this->assertTrue(auth()->loggedIn());
    }

    public function testCodeStepShowsTheExpiredStateWithoutAPendingSignIn(): void
    {
        $page = new TestResponse((new TotpAction())->show());

        $this->assertInertia($page, 'App/Auth/TwoFactor', function (array $props): void {
            $this->assertTrue($props['expired']);
        });
    }

    public function testRecoveryCodeWorksOnceAtLogin(): void
    {
        [, $codes] = $this->enableTwoFactor();

        $this->post('masuk', ['email' => 'budi@example.test', 'password' => self::PASSWORD]);
        $this->withSession()->post('verifikasi', ['code' => strtolower($codes[0])])->assertRedirect();
        $this->assertTrue(auth()->loggedIn());
        $this->assertSame(7, service('twoFactor')->remainingRecoveryCodes((int) $this->user->id));
    }

    public function testWrongCodesCancelTheLogin(): void
    {
        $this->enableTwoFactor();
        $this->post('masuk', ['email' => 'budi@example.test', 'password' => self::PASSWORD]);

        for ($i = 1; $i < 5; $i++) {
            $this->withSession()->post('verifikasi', ['code' => '000000'])->assertRedirectTo(site_url('verifikasi'));
        }

        $last = $this->withSession()->post('verifikasi', ['code' => '000000']);
        $last->assertRedirectTo(site_url('masuk'));
        $this->assertFalse(auth()->loggedIn());
        $this->assertNull(auth('session')->getAuthenticator()->getPendingUser());
    }

    public function testUserWithoutTwoFactorLogsInDirectly(): void
    {
        $login = $this->post('masuk', ['email' => 'budi@example.test', 'password' => self::PASSWORD]);

        $this->assertStringEndsWith('/admin', $login->getRedirectUrl());
        $this->assertTrue(auth()->loggedIn());
    }

    public function testRoleRequirementSendsUserToSetup(): void
    {
        setting('TwoFactor.requiredRoles', ['panitia']);

        $result = $this->actingAs($this->user)->get('admin');
        $result->assertRedirectTo(site_url('admin/profil/verifikasi-dua-langkah'));

        $this->assertInertia($this->actingAs($this->user)->get('admin/profil/verifikasi-dua-langkah'), 'Profil/DuaLangkah', function (array $props): void {
            $this->assertTrue($props['required']);
        });
    }

    public function testRequiredTwoFactorCannotBeTurnedOff(): void
    {
        $this->enableTwoFactor();
        setting('TwoFactor.requiredRoles', ['panitia']);

        $this->actingAs($this->user)->post('admin/profil/verifikasi-dua-langkah/matikan', ['password' => self::PASSWORD]);

        $this->assertTrue(service('twoFactor')->isEnabled((int) $this->user->id));
    }

    public function testProfilePageForEveryStaffMember(): void
    {
        $this->get('admin/profil')->assertRedirectTo(site_url('masuk'));

        $this->user->addGroup('petugas_tes');
        $page = $this->actingAs($this->user)->get('admin/profil');
        $this->assertInertia($page, 'Profil/Index', function (array $props): void {
            $this->assertSame('Budi Santoso', $props['account']['name']);
            $this->assertSame('budi', $props['account']['username']);
            $this->assertSame('budi@example.test', $props['account']['email']);
            $this->assertEqualsCanonicalizing(['Panitia', 'Petugas Tes'], $props['account']['roles']);
            $this->assertSame(['enabled' => false, 'required' => false], $props['twoFactor']);
            $this->assertSame(site_url('admin/profil/kata-sandi'), $props['links']['password']);
            $this->assertSame('Profil Saya', $props['title']);
        });
    }

    public function testEnabledPageShowsStatusAndRemainingCodes(): void
    {
        $this->enableTwoFactor();
        setting('TwoFactor.requiredRoles', ['panitia']);

        $this->assertInertia($this->actingAs($this->user)->get('admin/profil/verifikasi-dua-langkah'), 'Profil/DuaLangkah', function (array $props): void {
            $this->assertTrue($props['enabled']);
            $this->assertTrue($props['required']);
            $this->assertSame(8, $props['remaining']);
            $this->assertNull($props['secret']);
            $this->assertNull($props['qr']);
        });

        $this->assertInertia($this->actingAs($this->user)->get('admin/profil'), 'Profil/Index', function (array $props): void {
            $this->assertSame(['enabled' => true, 'required' => true], $props['twoFactor']);
        });
    }

    public function testRegeneratingCodesNeedsThePasswordAndShowsThemOnce(): void
    {
        [, $old] = $this->enableTwoFactor();

        $wrong = $this->actingAs($this->user)->post('admin/profil/verifikasi-dua-langkah/kode-cadangan', ['password' => 'salah']);
        $wrong->assertRedirectTo(site_url('admin/profil/verifikasi-dua-langkah'));
        $this->assertArrayHasKey('regen_password', $_SESSION['errors']);
        $this->assertTrue(service('twoFactor')->verify((int) $this->user->id, $old[0]));

        $_SESSION = [];
        $this->actingAs($this->user)->post('admin/profil/verifikasi-dua-langkah/kode-cadangan', ['password' => self::PASSWORD])
            ->assertRedirectTo(site_url('admin/profil/verifikasi-dua-langkah/kode-cadangan'));
        $this->seeInDatabase('audit_logs', ['event' => '2fa_recovery_regenerated', 'subject_id' => $this->user->id]);
        $this->assertFalse(service('twoFactor')->verify((int) $this->user->id, $old[1]));

        $this->assertInertia($this->withSession()->get('admin/profil/verifikasi-dua-langkah/kode-cadangan'), 'Profil/KodeCadangan');
        $this->withSession()->get('admin/profil/verifikasi-dua-langkah/kode-cadangan')->assertRedirectTo(site_url('admin/profil/verifikasi-dua-langkah'));
    }

    public function testDisableNeedsThePassword(): void
    {
        $this->enableTwoFactor();

        $this->actingAs($this->user)->post('admin/profil/verifikasi-dua-langkah/matikan', ['password' => 'salah'])->assertSessionHas('errors');
        $this->assertArrayHasKey('disable_password', $_SESSION['errors']);
        $this->assertTrue(service('twoFactor')->isEnabled((int) $this->user->id));

        $this->actingAs($this->user)->post('admin/profil/verifikasi-dua-langkah/matikan', ['password' => self::PASSWORD]);
        $this->assertFalse(service('twoFactor')->isEnabled((int) $this->user->id));
    }

    public function testForcedPasswordChange(): void
    {
        $this->user->forcePasswordReset();

        $this->actingAs($this->user)->get('admin')->assertRedirectTo(site_url('admin/profil/kata-sandi'));

        $result = $this->actingAs($this->user)->post('admin/profil/kata-sandi', [
            'current_password' => self::PASSWORD,
            'password'         => 'Pagi-Cerah-Sekali-88',
            'password_confirm' => 'Pagi-Cerah-Sekali-88',
        ]);

        $result->assertRedirectTo(site_url('admin/profil'));
        $user = model(UserModel::class, false)->findById($this->user->id);
        $this->assertFalse($user->requiresPasswordReset());
        $this->assertTrue(service('passwords')->verify('Pagi-Cerah-Sekali-88', $user->password_hash));
    }

    public function testForcedPasswordChangeLandsOnTheReactPage(): void
    {
        $this->user->forcePasswordReset();

        $redirect = $this->actingAs($this->user)->withHeaders($this->inertiaHeaders())->get('admin/baru');
        $redirect->assertRedirectTo(site_url('admin/profil/kata-sandi'));

        $page = $this->actingAs($this->user)->withSession()->withHeaders($this->inertiaHeaders())->get('admin/profil/kata-sandi');
        $this->assertInertia($page, 'Profil/KataSandi', function (array $props, array $page): void {
            $this->assertTrue($props['forced']);
            $this->assertSame('Silakan buat kata sandi baru sebelum melanjutkan.', $page['flash']['warning']);
            $this->assertSame('Ganti Kata Sandi', $props['breadcrumbs'][2]['label']);
            $this->assertNotEmpty($props['menu']);
        });
    }

    public function testPasswordPageForEveryStaffMember(): void
    {
        $this->get('admin/profil/kata-sandi')->assertRedirectTo(site_url('masuk'));

        $page = $this->actingAs($this->user)->get('admin/profil/kata-sandi');
        $this->assertInertia($page, 'Profil/KataSandi', function (array $props): void {
            $this->assertFalse($props['forced']);
            $this->assertSame(site_url('admin/profil/kata-sandi'), $props['action']);
            $this->assertSame(lang('Akun.passwordTitle'), $props['title']);
            $this->assertSame('Batal', $props['t']['App']['cancel']);
        });
    }

    public function testReactPasswordChangeRedirectsToTheProfile(): void
    {
        $result = $this->actingAs($this->user)->withHeaders($this->inertiaHeaders())->post('admin/profil/kata-sandi', [
            'current_password' => self::PASSWORD,
            'password'         => 'Pagi-Cerah-Sekali-88',
            'password_confirm' => 'Pagi-Cerah-Sekali-88',
        ]);

        // The profile is a React page too: a normal Inertia redirect.
        $result->assertRedirectTo(site_url('admin/profil'));
        $this->assertSame(lang('Akun.passwordSaved'), session('message'));
        $user = model(UserModel::class, false)->findById($this->user->id);
        $this->assertTrue(service('passwords')->verify('Pagi-Cerah-Sekali-88', $user->password_hash));
    }

    public function testPasswordChangeNeedsCurrentPassword(): void
    {
        $result = $this->actingAs($this->user)->post('admin/profil/kata-sandi', [
            'current_password' => 'bukan-ini',
            'password'         => 'Pagi-Cerah-Sekali-88',
            'password_confirm' => 'Pagi-Cerah-Sekali-88',
        ]);

        $result->assertSessionHas('errors');
        $user = model(UserModel::class, false)->findById($this->user->id);
        $this->assertTrue(service('passwords')->verify(self::PASSWORD, $user->password_hash));
    }
}
