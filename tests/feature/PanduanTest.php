<?php

declare(strict_types=1);

use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Models\UserModel;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Modules\Panduan\Libraries\GuideBuilder;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;

/**
 * Guide pages: the public guide for applicants and parents (/panduan) and the staff
 * guides inside the dashboard (/admin/panduan), each role its own (D-097).
 *
 * @internal
 */
final class PanduanTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;

    protected $namespace;
    protected $refresh = true;

    private function makeUser(string $group): User
    {
        $users = model(UserModel::class, false);
        $users->save(new User(['username' => $group . 'x', 'email' => $group . '@example.test', 'password' => 'Rahasia-Kuat-2027', 'full_name' => ucfirst($group) . ' Test']));
        $user = $users->findById($users->getInsertID());
        $user->addGroup($group);
        $user->activate();

        return $user;
    }

    public function testIndexOpensTheOnlyPublicGuide(): void
    {
        $this->get('panduan')->assertRedirectTo(site_url('panduan/calon-murid'));
    }

    public function testPublicGuideHasNoStaffSectionsOrLinks(): void
    {
        $result = $this->get('panduan/calon-murid');

        $this->assertInertia($result, 'Panduan/Show', function (array $props): void {
            $this->assertSame('calon-murid', $props['guide']['slug']);
            $this->assertSame('Panduan Calon Murid dan Orang Tua', $props['guide']['title']);
            $this->assertSame([], $props['others']);
            // The only public guide: no guide list to go back to.
            $this->assertNull($props['links']['index']);
            $this->assertSame(site_url('/'), $props['links']['home']);
        });

        // No staff sections ("semua-petugas") and no staff guides offered on the public site.
        $result->assertDontSee('Masuk ke dasbor');
        $result->assertDontSee('panduan/panitia');
        $result->assertDontSee('panduan/admin-sekolah');
        $result->assertDontSee('panduan/super-admin');
    }

    public function testPublicGuideIsSentInSectionsWithAnchors(): void
    {
        $this->assertInertia($this->get('panduan/calon-murid'), 'Panduan/Show', function (array $props): void {
            $sections = $props['guide']['sections'];
            $titles   = array_column($sections, 'title');

            $this->assertNotEmpty($sections);
            $this->assertContains('Apa yang bisa Anda lakukan', $titles);
            $this->assertContains('Mendaftar online', $titles);
            // Sections of the other modules follow the Panduan module's own file.
            $this->assertSame('Apa yang bisa Anda lakukan', $titles[0]);

            $ids = array_column($sections, 'id');
            $this->assertSame($ids, array_values(array_unique($ids)));

            foreach ($sections as $section) {
                $this->assertMatchesRegularExpression('/\A[a-z0-9-]+\z/', $section['id']);
                // The page prints the heading; the HTML holds only the section's text.
                $this->assertStringNotContainsString('<h2', $section['html']);
                $this->assertNotSame('', $section['html']);
            }

            // Placeholders filled in; the Markdown cannot inject scripts.
            $all = implode("\n", array_column($sections, 'html'));
            $this->assertStringNotContainsString('{nama_sekolah}', $all);
            $this->assertStringNotContainsString('<script', $all);
        });
    }

    public function testGuidesHaveASearchBoxAndCover(): void
    {
        // D-097: the page searches its sections in the browser; it gets their text and the search box texts.
        // The painted cover is gone (isometric art comes later, D-135/D-141).
        $this->assertInertia($this->get('panduan/calon-murid'), 'Panduan/Show', function (array $props): void {
            $texts = $props['t']['Panduan'];

            $this->assertSame(lang('Panduan.searchLabel'), $texts['searchLabel']);

            foreach (['searchHint', 'searchFound', 'searchNone', 'searchClear', 'contents', 'otherGuides', 'empty', 'help'] as $key) {
                $this->assertNotSame('', $texts[$key] ?? '', $key);
            }

            $this->assertStringContainsString('{n}', $texts['searchFound']);
            $this->assertStringContainsString('{0}', $texts['help']);
        });
    }

    public function testHelpLinksTheCommitteeWhatsapp(): void
    {
        setting('School.whatsapp', '');
        $this->assertInertia($this->get('panduan/calon-murid'), 'Panduan/Show', function (array $props): void {
            $this->assertNull($props['help']);
        });

        setting('School.whatsapp', '0812-3456-7890');
        $this->assertInertia($this->get('panduan/calon-murid'), 'Panduan/Show', function (array $props): void {
            $this->assertSame('0812-3456-7890', $props['help']['whatsapp']);
            $this->assertSame(whatsapp_url('0812-3456-7890'), $props['help']['url']);
            $this->assertStringStartsWith('https://', $props['help']['url']);
        });
        setting()->forget('School.whatsapp');
    }

    public function testTranslatedGuideFilesAreUsed(): void
    {
        $this->assertInertia($this->get('ar/panduan/calon-murid'), 'Panduan/Show', function (array $props): void {
            $this->assertSame('rtl', $props['dir']);
            $this->assertContains('التسجيل عبر الإنترنت', array_column($props['guide']['sections'], 'title'));
            $this->assertSame(lang('Panduan.searchLabel', [], 'ar'), $props['t']['Panduan']['searchLabel']);
            // Title and description from Panduan.roles in the page's language (D-109).
            $this->assertSame(lang('Panduan.pageTitle', [lang('Panduan.roles.calon-murid.title', [], 'ar')], 'ar'), $props['guide']['title']);
        });

        $this->assertInertia($this->get('en/panduan/calon-murid'), 'Panduan/Show', function (array $props): void {
            $this->assertContains('Registering online', array_column($props['guide']['sections'], 'title'));
            $this->assertStringContainsString('href="' . esc(base_url('en/daftar'), 'attr') . '"', implode('', array_column($props['guide']['sections'], 'html')));
        });

        $this->assertInertia($this->get('panduan/calon-murid'), 'Panduan/Show', function (array $props): void {
            $this->assertContains('Mendaftar online', array_column($props['guide']['sections'], 'title'));
        });
    }

    public function testStaffGuidesAreNotPublic(): void
    {
        foreach (['panitia', 'admin-sekolah', 'super-admin'] as $slug) {
            $result = $this->get('panduan/' . $slug);
            $result->assertStatus(301);
            $result->assertRedirectTo(site_url('admin/panduan/' . $slug));
            $this->get('admin/panduan/' . $slug)->assertRedirectTo(site_url('masuk'));
        }
    }

    public function testOldRoleGuidesRedirectIntoTheDashboard(): void
    {
        // Moved slugs answer with a permanent redirect (301).
        $result = $this->get('panduan/panitia-pendaftaran');
        $result->assertStatus(301);
        $result->assertRedirectTo(site_url('admin/panduan/panitia'));
        $this->get('panduan/petugas-tes')->assertRedirectTo(site_url('admin/panduan/panitia'));
        $this->get('panduan/kepala-sekolah')->assertRedirectTo(site_url('admin/panduan/admin-sekolah'));
    }

    public function testPanitiaReadsOnlyTheirOwnGuide(): void
    {
        $user = $this->makeUser('panitia');

        $this->actingAs($user)->get('admin/panduan')->assertRedirectTo(site_url('admin/panduan/panitia'));

        $result = $this->actingAs($user)->get('admin/panduan/panitia');
        $result->assertOK();
        $result->assertSee('Panduan Panitia');
        $result->assertSee('Apa yang bisa Anda lakukan');
        $result->assertSee('Verifikasi dua langkah');
        $result->assertDontSee('Menambah pengguna');
        $result->assertSee('guide/panduan-petugas.webp');

        $this->actingAs($user)->get('admin/panduan/admin-sekolah')->assertStatus(404);
        $this->actingAs($user)->get('admin/panduan/super-admin')->assertStatus(404);
    }

    public function testAdminSekolahReadsOnlyTheirOwnGuide(): void
    {
        $user = $this->makeUser('admin');

        $this->actingAs($user)->get('admin/panduan')->assertRedirectTo(site_url('admin/panduan/admin-sekolah'));
        $this->actingAs($user)->get('admin/panduan/admin-sekolah')->assertSee('Menambah pengguna');
        $this->actingAs($user)->get('admin/panduan/panitia')->assertStatus(404);
        $this->actingAs($user)->get('admin/panduan/super-admin')->assertStatus(404);
    }

    public function testSuperAdminReadsEveryStaffGuide(): void
    {
        $user = $this->makeUser('superadmin');

        $list = $this->actingAs($user)->get('admin/panduan');
        $list->assertOK();
        $list->assertSee('Panduan Panitia');
        $list->assertSee('Panduan Admin Sekolah');
        $list->assertSee('Panduan Super Admin');
        $list->assertSee(site_url('panduan/calon-murid'));

        $guide = $this->actingAs($user)->get('admin/panduan/super-admin');
        $guide->assertSee('Mewajibkan verifikasi dua langkah');
        $guide->assertSee('Menambah pengguna');
        $this->actingAs($user)->get('admin/panduan/panitia')->assertOK();
    }

    public function testUnknownRoleIsNotFound(): void
    {
        $this->get('panduan/tidak-ada')->assertStatus(404);
        $this->actingAs($this->makeUser('panitia'))->get('admin/panduan/tidak-ada')->assertStatus(404);
    }

    public function testHeadingsGetAnchors(): void
    {
        $builder = new GuideBuilder(service('modules'), require APPPATH . 'Modules/Panduan/Config/Roles.php');
        $guide   = $builder->render('admin-sekolah');

        $this->assertNotEmpty($guide['toc']);
        $this->assertStringContainsString('<h2 id="' . $guide['toc'][0]['id'] . '">', $guide['html']);
    }
}
