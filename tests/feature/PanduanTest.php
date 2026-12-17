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
        $this->get('panduan/petugas-daftar-ulang')->assertRedirectTo(site_url('admin/panduan/panitia'));
        // Petugas Tes is a role again (D-130): its old public address leads to its own guide.
        $this->get('panduan/petugas-tes')->assertRedirectTo(site_url('admin/panduan/petugas-tes'));
        $this->get('panduan/kepala-sekolah')->assertRedirectTo(site_url('admin/panduan/pimpinan'));
    }

    /**
     * Text of every section of a guide page, for assertions on the guide content.
     *
     * @param array<string, mixed> $props
     */
    private static function guideText(array $props): string
    {
        return implode("\n", array_map(static fn (array $section): string => $section['title'] . "\n" . $section['html'], $props['guide']['sections']));
    }

    /**
     * D-160: the Pewawancara guide follows the per-user interview permission, not a role.
     */
    public function testInterviewPermissionOpensThePewawancaraGuide(): void
    {
        $user = $this->makeUser('panitia');
        $this->actingAs($user)->get('admin/panduan/pewawancara')->assertStatus(404);

        $user->addPermission('wawancara.view');
        $this->assertInertia($this->actingAs($user)->get('admin/panduan'), 'Panduan/Admin/Index', function (array $props): void {
            $this->assertSame(['panitia', 'pewawancara'], array_column($props['guides'], 'slug'));
        });
        $this->assertInertia($this->actingAs($user)->get('admin/panduan/pewawancara'), 'Panduan/Admin/Show', function (array $props): void {
            $this->assertSame('Panduan Pewawancara', $props['title']);
            $this->assertStringContainsString('draf', mb_strtolower(self::guideText($props)));
        });
    }

    public function testPanitiaReadsOnlyTheirOwnGuide(): void
    {
        $user = $this->makeUser('panitia');

        // The list: their own guide (with its sections for the search), the other staff guides without a link.
        $this->assertInertia($this->actingAs($user)->get('admin/panduan'), 'Panduan/Admin/Index', function (array $props): void {
            $this->assertSame('Panduan Penggunaan', $props['title']);
            $this->assertSame(['panitia'], array_column($props['guides'], 'slug'));
            $this->assertTrue($props['guides'][0]['mine']);
            $this->assertSame('Panduan Panitia', $props['guides'][0]['title']);
            $this->assertSame(site_url('admin/panduan/panitia'), $props['guides'][0]['url']);
            $this->assertNotEmpty($props['guides'][0]['sections']);
            $text = implode(' ', array_column($props['guides'][0]['sections'], 'text'));
            $this->assertStringContainsString('Verifikasi dua langkah', implode(' ', array_column($props['guides'][0]['sections'], 'title')) . ' ' . $text);
            $this->assertStringNotContainsString('<', $text);
            $this->assertSame(['admin-sekolah', 'pimpinan', 'bendahara', 'petugas-tes', 'petugas-perlengkapan', 'pewawancara', 'super-admin'], array_column($props['locked'], 'slug'));
            $this->assertArrayNotHasKey('url', $props['locked'][0]);
            $this->assertSame(site_url('panduan/calon-murid'), $props['public'][0]['url']);
        });

        $this->assertInertia($this->actingAs($user)->get('admin/panduan/panitia'), 'Panduan/Admin/Show', function (array $props): void {
            $this->assertSame('Panduan Panitia', $props['title']);
            $this->assertSame(['Dasbor', 'Panduan Penggunaan', 'Panitia'], array_column($props['breadcrumbs'], 'label'));
            $this->assertSame([], $props['others']);
            $this->assertSame(site_url('admin/panduan'), $props['links']['index']);
            $text = self::guideText($props) . $props['guide']['intro'];
            $this->assertStringContainsString('Apa yang bisa Anda lakukan', $text);
            $this->assertStringContainsString('Verifikasi dua langkah', $text);
            $this->assertStringNotContainsString('Menambah pengguna', $text);
            // The painted cover is gone, as on the public guide (isometric art comes later, D-135/D-141).
            $this->assertStringNotContainsString('panduan-petugas.webp', $text);
        });

        $this->actingAs($user)->get('admin/panduan/admin-sekolah')->assertStatus(404);
        $this->actingAs($user)->get('admin/panduan/super-admin')->assertStatus(404);
        $this->actingAs($user)->get('admin/panduan/pimpinan')->assertStatus(404);
    }

    public function testAdminSekolahReadsOnlyTheirOwnGuide(): void
    {
        $user = $this->makeUser('admin');

        $this->assertInertia($this->actingAs($user)->get('admin/panduan'), 'Panduan/Admin/Index', function (array $props): void {
            $this->assertSame(['admin-sekolah'], array_column($props['guides'], 'slug'));
        });
        $this->assertInertia($this->actingAs($user)->get('admin/panduan/admin-sekolah'), 'Panduan/Admin/Show', function (array $props): void {
            $this->assertStringContainsString('Menambah pengguna', self::guideText($props));
        });
        $this->actingAs($user)->get('admin/panduan/panitia')->assertStatus(404);
        $this->actingAs($user)->get('admin/panduan/super-admin')->assertStatus(404);
    }

    public function testSuperAdminReadsEveryStaffGuide(): void
    {
        $user = $this->makeUser('superadmin');

        $this->assertInertia($this->actingAs($user)->get('admin/panduan'), 'Panduan/Admin/Index', function (array $props): void {
            // Their own guide first, then every other staff guide; nothing locked.
            $this->assertSame(['super-admin', 'admin-sekolah', 'panitia', 'pimpinan', 'bendahara', 'petugas-tes', 'petugas-perlengkapan', 'pewawancara'], array_column($props['guides'], 'slug'));
            $this->assertSame([true, false], array_values(array_unique(array_column($props['guides'], 'mine'))));
            $this->assertContains('Panduan Panitia', array_column($props['guides'], 'title'));
            $this->assertSame([], $props['locked']);
            $this->assertSame(site_url('panduan/calon-murid'), $props['public'][0]['url']);
        });

        $this->assertInertia($this->actingAs($user)->get('admin/panduan/super-admin'), 'Panduan/Admin/Show', function (array $props): void {
            $text = self::guideText($props);
            $this->assertStringContainsString('Mewajibkan verifikasi dua langkah', $text);
            $this->assertStringContainsString('Menambah pengguna', $text);
            $this->assertContains('Panduan Panitia', array_column($props['others'], 'title'));
        });
        $this->actingAs($user)->get('admin/panduan/panitia')->assertOK();
    }

    public function testNewRolesReadTheirOwnGuides(): void
    {
        $expected = [
            'pimpinan'             => ['pimpinan', ['Statistik', 'Pengunjung', 'Data Pendaftar']],
            'bendahara'            => ['bendahara', ['Data Pendaftar', 'pembayaran']],
            'petugas_tes'          => ['petugas-tes', ['Kehadiran Tes', 'Catat Hadir', 'Tidak hadir']],
            'petugas_perlengkapan' => ['petugas-perlengkapan', ['perlengkapan']],
        ];

        // Guests sign in first.
        $this->get('admin/panduan/pimpinan')->assertRedirectTo(site_url('masuk'));
        $this->get('admin/panduan')->assertRedirectTo(site_url('masuk'));

        foreach ($expected as $group => [$slug, $phrases]) {
            $user = $this->makeUser($group);

            $this->assertInertia($this->actingAs($user)->get('admin/panduan'), 'Panduan/Admin/Index', function (array $props) use ($slug): void {
                $this->assertSame([$slug], array_column($props['guides'], 'slug'));
                $this->assertNotContains($slug, array_column($props['locked'], 'slug'));
            });

            $this->assertInertia($this->actingAs($user)->get('admin/panduan/' . $slug), 'Panduan/Admin/Show', function (array $props) use ($phrases): void {
                $text = self::guideText($props) . $props['guide']['intro'];

                foreach ($phrases as $phrase) {
                    $this->assertStringContainsString($phrase, $text);
                }

                // Every staff guide ends with the part for all staff (password, two-step verification).
                $this->assertStringContainsString('Verifikasi dua langkah', $text);
            });

            $this->actingAs($user)->get('admin/panduan/panitia')->assertStatus(404);
            $this->actingAs($user)->get('admin/panduan/admin-sekolah')->assertStatus(404);
        }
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
