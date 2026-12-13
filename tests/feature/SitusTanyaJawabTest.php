<?php

declare(strict_types=1);

use App\Commands\Branding;
use App\Libraries\ModuleRegistry;
use App\Models\UserModel;
use CodeIgniter\CLI\Commands;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Test\StreamFilterTrait;
use Config\Services;
use Modules\Situs\Libraries\AnswerRenderer;
use Modules\Situs\Models\SiteQuestionModel;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;

/**
 * Tanya Jawab (D-072): admin screen /admin/tanya-jawab, public /tanya-jawab,
 * the public menu link and the starter questions in the branding pack.
 *
 * @internal
 */
final class SitusTanyaJawabTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;
    use StreamFilterTrait;

    private const CLIENT_FILE = ROOTPATH . 'clients/smp-nu-al-maruf-kudus/tanya-jawab.json';

    protected $namespace;
    protected $refresh = true;
    private SiteQuestionModel $questions;
    private ?string $tmpDir = null;

    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
        Services::resetSingle('auth');
        Services::resetSingle('audit');
        service('routes')->loadRoutes();
        $this->questions = model(SiteQuestionModel::class, false);
    }

    protected function tearDown(): void
    {
        if ($this->tmpDir !== null) {
            foreach ([$this->tmpDir . '/branding/branding.json', $this->tmpDir . '/tanya-jawab.json'] as $file) {
                @unlink($file);
            }

            @rmdir($this->tmpDir . '/branding');
            @rmdir($this->tmpDir);
        }

        Services::resetSingle('modules');
        Services::resetSingle('routes');
        Services::resetSingle('router');
        parent::tearDown();
    }

    private function makeUser(string $username, string $group): User
    {
        $users = model(UserModel::class, false);
        $users->save(new User(['username' => $username, 'email' => $username . '@example.test', 'password' => 'Rahasia-Kuat-2027', 'full_name' => ucfirst($username) . ' Test']));
        $user = $users->findById($users->getInsertID());
        $user->addGroup($group);
        $user->activate();

        return $user;
    }

    /**
     * @return array<string, int> question => id
     */
    private function seed(): array
    {
        $rows = [
            ['topic' => 'Pendaftaran', 'question' => 'Bagaimana cara mendaftar?', 'answer' => "Isi [formulir](/daftar).\n\n- Siapkan berkas.", 'sort_order' => 10, 'is_published' => 1],
            ['topic' => 'Pendaftaran', 'question' => 'Perlu membuat akun?', 'answer' => 'Tidak perlu.', 'sort_order' => 20, 'is_published' => 1],
            ['topic' => 'Biaya', 'question' => 'Berapa biayanya?', 'answer' => 'Hubungi panitia.', 'sort_order' => 30, 'is_published' => 1],
            ['topic' => 'Biaya', 'question' => 'Ada beasiswa?', 'answer' => '[ISI SEKOLAH: jenis beasiswa]', 'sort_order' => 40, 'is_published' => 0],
        ];
        $ids = [];

        foreach ($rows as $row) {
            $ids[$row['question']] = (int) $this->questions->insert($row);
        }

        return $ids;
    }

    /**
     * @return list<string>
     */
    private function orderedQuestions(): array
    {
        return array_column($this->questions->ordered(), 'question');
    }

    public function testPermissions(): void
    {
        $id = $this->seed()['Berapa biayanya?'];

        $this->get('admin/tanya-jawab')->assertRedirectTo(site_url('masuk'));
        $this->post('admin/tanya-jawab/tambah', ['topic' => 'X'])->assertRedirectTo(site_url('masuk'));

        $panitia = $this->makeUser('panitia1', 'panitia');
        $this->actingAs($panitia)->get('admin/tanya-jawab')->assertRedirectTo(site_url('admin/akses-ditolak'));
        $this->actingAs($panitia)->get("admin/tanya-jawab/{$id}/ubah")->assertRedirectTo(site_url('admin/akses-ditolak'));
        $this->actingAs($panitia)->post("admin/tanya-jawab/{$id}/hapus")->assertRedirectTo(site_url('admin/akses-ditolak'));
        $this->actingAs($panitia)->post("admin/tanya-jawab/{$id}/tampilkan", ['tampil' => '0'])->assertRedirectTo(site_url('admin/akses-ditolak'));
        $this->seeInDatabase('site_questions', ['id' => $id, 'deleted_at' => null, 'is_published' => 1]);

        $this->actingAs($this->makeUser('tes1', 'petugas_tes'))->get('admin/tanya-jawab')->assertRedirectTo(site_url('admin/akses-ditolak'));
        $this->actingAs($this->makeUser('pimpinan1', 'pimpinan'))->get('admin/tanya-jawab')->assertRedirectTo(site_url('admin/akses-ditolak'));
        $this->actingAs($panitia)->post('admin/tanya-jawab/urutkan', ['ids' => [(string) $id]])->assertRedirectTo(site_url('admin/akses-ditolak'));

        $this->assertInertia($this->actingAs($this->makeUser('super1', 'superadmin'))->get('admin/tanya-jawab'), 'Situs/Admin/TanyaJawab');
        $this->assertInertia($this->actingAs($this->makeUser('admin1', 'admin'))->get('admin/tanya-jawab'), 'Situs/Admin/TanyaJawab', function (array $props) use ($id): void {
            $this->assertSame('Tanya jawab', $props['title']);
            $this->assertSame(['Dasbor', 'Website', 'Tanya jawab'], array_column($props['breadcrumbs'], 'label'));
            $this->assertSame(['Pendaftaran', 'Biaya'], array_column($props['groups'], 'topic'));
            $this->assertSame(['Berapa biayanya?', 'Ada beasiswa?'], array_column($props['groups'][1]['items'], 'question'));
            $this->assertSame(1, $props['incomplete']);
            $this->assertTrue($props['groups'][1]['items'][1]['incomplete']);
            $this->assertSame($id, $props['groups'][1]['items'][0]['id']);
            $this->assertSame(site_url("admin/tanya-jawab/{$id}/ubah"), $props['groups'][1]['items'][0]['links']['update']);
            $this->assertNull($props['editing']);
            $this->assertSame(site_url('admin/tanya-jawab/urutkan'), $props['links']['order']);
            $this->assertSame(site_url('admin/tanya-jawab/topik/urutkan'), $props['links']['topicOrder']);
        });
    }

    public function testAdminEmptyState(): void
    {
        $this->assertInertia($this->actingAs($this->makeUser('admin1', 'admin'))->get('admin/tanya-jawab'), 'Situs/Admin/TanyaJawab', function (array $props): void {
            $this->assertSame([], $props['groups']);
            $this->assertSame(0, $props['incomplete']);
        });
    }

    public function testAdminAddsAQuestionIntoItsTopicAndItIsAudited(): void
    {
        $this->seed();
        $admin = $this->makeUser('admin1', 'admin');

        $this->assertInertia($this->actingAs($admin)->get('admin/tanya-jawab/tambah?topik=Biaya'), 'Situs/Admin/TanyaJawab', function (array $props): void {
            $this->assertSame('new', $props['editing']);
            $this->assertSame(['topic' => 'Biaya', 'question' => ''], $props['prefill']);
        });
        $this->actingAs($admin)->post('admin/tanya-jawab/tambah', [
            'topic' => '  pendaftaran ', 'question' => 'Bisa lewat HP?', 'answer' => 'Bisa.', 'is_published' => '1',
        ])->assertRedirectTo(site_url('admin/tanya-jawab'));

        $this->assertSame(['Bagaimana cara mendaftar?', 'Perlu membuat akun?', 'Bisa lewat HP?', 'Berapa biayanya?', 'Ada beasiswa?'], $this->orderedQuestions());
        $row = $this->questions->where('question', 'Bisa lewat HP?')->first();
        $this->seeInDatabase('audit_logs', ['event' => 'created', 'subject_type' => 'site_questions', 'subject_id' => (string) $row['id']]);
    }

    public function testValidationAndPlaceholderGuard(): void
    {
        $ids   = $this->seed();
        $admin = $this->makeUser('admin1', 'admin');

        $this->actingAs($admin)->post('admin/tanya-jawab/tambah', ['topic' => '', 'question' => '', 'answer' => '', 'is_published' => '1']);
        $errors = session('errors');
        $this->assertSame('Isi topik pertanyaan.', $errors['topic']);
        $this->assertSame('Isi pertanyaannya.', $errors['question']);
        $this->assertSame('Isi jawabannya.', $errors['answer']);

        $id = $ids['Ada beasiswa?'];
        $this->actingAs($admin)->post("admin/tanya-jawab/{$id}/ubah", ['topic' => 'Biaya', 'question' => 'Ada beasiswa?', 'answer' => '[ISI SEKOLAH: jenis beasiswa]', 'is_published' => '1']);
        $this->assertStringContainsString('[ISI SEKOLAH]', session('errors')['answer']);
        $this->seeInDatabase('site_questions', ['id' => $id, 'is_published' => 0]);

        $this->actingAs($admin)->post("admin/tanya-jawab/{$id}/tampilkan", ['tampil' => '1'])->assertRedirectTo(site_url('admin/tanya-jawab'));
        $this->seeInDatabase('site_questions', ['id' => $id, 'is_published' => 0]);

        $this->actingAs($admin)->post("admin/tanya-jawab/{$id}/ubah", ['topic' => 'Biaya', 'question' => 'Ada beasiswa?', 'answer' => 'Ada, untuk murid berprestasi.', 'is_published' => '1'])
            ->assertRedirectTo(site_url('admin/tanya-jawab'));
        $this->seeInDatabase('site_questions', ['id' => $id, 'is_published' => 1, 'answer' => 'Ada, untuk murid berprestasi.']);
        $this->seeInDatabase('audit_logs', ['event' => 'updated', 'subject_type' => 'site_questions', 'subject_id' => (string) $id]);
    }

    public function testHideShowAndDelete(): void
    {
        $ids   = $this->seed();
        $admin = $this->makeUser('admin1', 'admin');
        $id    = $ids['Berapa biayanya?'];

        $this->actingAs($admin)->post("admin/tanya-jawab/{$id}/tampilkan", ['tampil' => '0'])->assertRedirectTo(site_url('admin/tanya-jawab'));
        $this->seeInDatabase('site_questions', ['id' => $id, 'is_published' => 0]);
        $this->get('tanya-jawab')->assertDontSee('Berapa biayanya?');

        $this->actingAs($admin)->post("admin/tanya-jawab/{$id}/tampilkan", ['tampil' => '1']);
        $this->seeInDatabase('site_questions', ['id' => $id, 'is_published' => 1]);

        $this->actingAs($admin)->post("admin/tanya-jawab/{$id}/hapus")->assertRedirectTo(site_url('admin/tanya-jawab'));
        $this->assertNull($this->questions->find($id));
        $this->seeInDatabase('audit_logs', ['event' => 'deleted', 'subject_type' => 'site_questions', 'subject_id' => (string) $id]);

        $this->actingAs($admin)->get('admin/tanya-jawab/999/ubah')->assertRedirectTo(site_url('admin/tanya-jawab'));
        $this->assertSame('Pertanyaan tidak ditemukan. Mungkin sudah dihapus.', session('error'));
    }

    public function testEditRouteOpensTheDialogWithTheQuestion(): void
    {
        $id = $this->seed()['Ada beasiswa?'];

        $this->assertInertia($this->actingAs($this->makeUser('admin1', 'admin'))->get("admin/tanya-jawab/{$id}/ubah"), 'Situs/Admin/TanyaJawab', function (array $props) use ($id): void {
            $this->assertSame($id, $props['editing']);
            $row = $props['groups'][1]['items'][1];
            $this->assertSame(['topic' => 'Biaya', 'question' => 'Ada beasiswa?', 'answer' => '[ISI SEKOLAH: jenis beasiswa]', 'is_published' => false], array_intersect_key($row['values'], array_flip(['topic', 'question', 'answer', 'is_published'])));
        });
    }

    public function testReorderQuestionsAndTopics(): void
    {
        $ids   = $this->seed();
        $admin = $this->makeUser('admin1', 'admin');

        // Inside a topic.
        $this->actingAs($admin)->post('admin/tanya-jawab/urutkan', ['ids' => [(string) $ids['Perlu membuat akun?'], (string) $ids['Bagaimana cara mendaftar?']]])
            ->assertRedirectTo(site_url('admin/tanya-jawab'));
        $this->assertSame('Urutan baru sudah disimpan.', session('message'));
        $this->assertSame(['Perlu membuat akun?', 'Bagaimana cara mendaftar?', 'Berapa biayanya?', 'Ada beasiswa?'], $this->orderedQuestions());
        $this->seeInDatabase('audit_logs', ['event' => 'updated', 'subject_type' => 'site_questions', 'subject_id' => (string) $ids['Perlu membuat akun?']]);

        // Never across topics, never a part of a topic, never unknown ids.
        foreach ([
            [$ids['Bagaimana cara mendaftar?'], $ids['Berapa biayanya?']],
            [$ids['Bagaimana cara mendaftar?']],
            [$ids['Bagaimana cara mendaftar?'], $ids['Perlu membuat akun?'], 999],
            [],
        ] as $bad) {
            $_SESSION = [];
            $this->actingAs($admin)->post('admin/tanya-jawab/urutkan', ['ids' => array_map('strval', $bad)])->assertRedirectTo(site_url('admin/tanya-jawab'));
            $this->assertNotNull(session('error'));
        }
        $this->assertSame(['Perlu membuat akun?', 'Bagaimana cara mendaftar?', 'Berapa biayanya?', 'Ada beasiswa?'], $this->orderedQuestions());

        // Whole topics.
        $this->actingAs($admin)->post('admin/tanya-jawab/topik/urutkan', ['ids' => ['Biaya', 'Pendaftaran']])->assertRedirectTo(site_url('admin/tanya-jawab'));
        $this->assertSame(['Berapa biayanya?', 'Ada beasiswa?', 'Perlu membuat akun?', 'Bagaimana cara mendaftar?'], $this->orderedQuestions());
        $this->assertSame([10, 20, 30, 40], array_map('intval', array_column($this->questions->ordered(), 'sort_order')));

        $_SESSION = [];
        $this->actingAs($admin)->post('admin/tanya-jawab/topik/urutkan', ['ids' => ['Biaya']]);
        $this->assertNotNull(session('error'));
        $this->assertSame(['Berapa biayanya?', 'Ada beasiswa?', 'Perlu membuat akun?', 'Bagaimana cara mendaftar?'], $this->orderedQuestions());
    }

    /**
     * Topic => questions of the page's props, in the order sent.
     *
     * @param array<string, mixed> $props
     *
     * @return array<string, list<string>>
     */
    private static function questionsByTopic(array $props): array
    {
        $out = [];

        foreach ($props['topics'] as $topic) {
            $out[$topic['topic']] = array_column($topic['items'], 'question');
        }

        return $out;
    }

    /**
     * Addresses in the public menu and footer of a page's props.
     *
     * @param array<string, mixed> $props
     *
     * @return list<string>
     */
    private static function chromeLinks(array $props): array
    {
        return [...array_column($props['site']['nav'], 'url'), ...array_column($props['site']['footerLinks'], 'href')];
    }

    public function testPublicPageGroupsTopicsAsAccordion(): void
    {
        $ids = $this->seed();

        // The React page (overhaul stage 7) renders the accordion; the server sends the topics in order.
        $this->assertInertia($this->get('tanya-jawab'), 'Situs/TanyaJawab', function (array $props) use ($ids): void {
            $this->assertSame(['pendaftaran', 'biaya'], array_column($props['topics'], 'slug'));
            $this->assertSame([
                'Pendaftaran' => ['Bagaimana cara mendaftar?', 'Perlu membuat akun?'],
                'Biaya'       => ['Berapa biayanya?'],
            ], self::questionsByTopic($props));

            // Each question its own anchor; the answer as safe HTML with the page's own links.
            $first = $props['topics'][0]['items'][0];
            $this->assertSame('pertanyaan-' . $ids['Bagaimana cara mendaftar?'], $first['id']);
            $this->assertStringContainsString('href="' . esc(site_url('daftar'), 'attr') . '"', $first['html']);
            $this->assertStringContainsString('<li>Siapkan berkas.</li>', $first['html']);

            $this->assertSame('Tanya Jawab', $props['t']['SitusPublik']['tanyaJawab']['title']);
            $this->assertSame('Pertanyaan Anda belum terjawab?', $props['t']['SitusPublik']['tanyaJawab']['moreTitle']);
            $this->assertSame('Beranda', $props['t']['App']['home']);
            $this->assertSame(site_url('/'), $props['links']['home']);
            // The empty state and the contact block link to the requirements page.
            $this->assertSame(site_url('persyaratan'), $props['links']['requirements']);
            // Public menu link while something is published.
            $this->assertSame(site_url('tanya-jawab'), $props['links']['qa']);
            $this->assertContains(site_url('tanya-jawab'), self::chromeLinks($props));
        });

        // A hidden question is never sent, not even its text.
        $this->get('tanya-jawab')->assertDontSee('Ada beasiswa?');
    }

    public function testTopicsFormAContentsThatHighlightsTheTopicInView(): void
    {
        $this->seed();
        // A topic without Latin letters still gets an anchor; topics never share one.
        $this->questions->insert(['topic' => '?!', 'question' => 'Tanda baca?', 'answer' => 'Ya.', 'sort_order' => 50, 'is_published' => 1]);
        $this->questions->insert(['topic' => '!!', 'question' => 'Tanda seru?', 'answer' => 'Ya.', 'sort_order' => 60, 'is_published' => 1]);

        // The topics are the page's contents list (D-088): each slug is the anchor the list links to and the
        // section the page watches to highlight the topic in view.
        $this->assertInertia($this->get('tanya-jawab'), 'Situs/TanyaJawab', function (array $props): void {
            $this->assertSame(['pendaftaran', 'biaya', 'topik', 'topik-2'], array_column($props['topics'], 'slug'));
            $this->assertSame('Topik', $props['t']['SitusPublik']['tanyaJawab']['topics']);
        });
    }

    public function testPublicPageHasASearchBox(): void
    {
        $this->seed();

        // D-097: the page filters the questions in the browser, so it gets every question with its answer and
        // the texts of the search box.
        $this->assertInertia($this->get('tanya-jawab'), 'Situs/TanyaJawab', function (array $props): void {
            foreach ($props['topics'] as $topic) {
                foreach ($topic['items'] as $item) {
                    $this->assertNotSame('', $item['question']);
                    $this->assertNotSame('', $item['html']);
                }
            }

            $texts = $props['t']['SitusPublik']['tanyaJawab'];
            $this->assertSame(lang('SitusPublik.tanyaJawab.searchLabel'), $texts['searchLabel']);

            foreach (['searchHint', 'searchFound', 'searchNone', 'searchClear'] as $key) {
                $this->assertNotSame('', $texts[$key] ?? '', $key);
            }

            $this->assertStringContainsString('{0}', $texts['searchFound']);
        });

        // No questions published: nothing to search (the page shows its empty state instead).
        $this->questions->where('id >', 0)->delete();
        $this->assertInertia($this->get('tanya-jawab'), 'Situs/TanyaJawab', function (array $props): void {
            $this->assertSame([], $props['topics']);
        });
    }

    public function testPublicPageWithoutQuestions(): void
    {
        $this->questions->insert(['topic' => 'Biaya', 'question' => 'Tersembunyi?', 'answer' => 'Ya.', 'is_published' => 0]);

        $page = $this->get('tanya-jawab');
        $this->assertInertia($page, 'Situs/TanyaJawab', function (array $props): void {
            $this->assertSame([], $props['topics']);
            $this->assertSame('Belum ada tanya jawab', $props['t']['SitusPublik']['tanyaJawab']['emptyTitle']);
            // The empty state links to the requirements and the schedule.
            $this->assertSame(site_url('persyaratan'), $props['links']['requirements']);
            $this->assertSame(site_url('jadwal'), $props['links']['schedule']);
            // No link to the page while nothing is published.
            $this->assertNull($props['links']['qa']);
            $this->assertNotContains(site_url('tanya-jawab'), self::chromeLinks($props));
        });
        $page->assertDontSee('Tersembunyi?');

        $this->assertInertia($this->get('/'), 'Situs/Beranda', function (array $props): void {
            $this->assertNull($props['links']['qa']);
            $this->assertNotContains(site_url('tanya-jawab'), self::chromeLinks($props));
        });
    }

    public function testQuestionsFollowThePageLanguageWithFallback(): void
    {
        $this->questions->insert(['topic' => 'Biaya', 'question' => 'Apakah gratis?', 'answer' => 'Ya, **gratis**.', 'topic_en' => 'Fees', 'question_en' => 'Is it free?', 'answer_en' => 'Yes, it is free.', 'question_ar' => 'هل التسجيل مجاني؟', 'answer_ar' => 'نعم، مجاني.', 'topic_ar' => 'الرسوم', 'sort_order' => 1, 'is_published' => 1]);
        $this->questions->insert(['topic' => 'Biaya', 'question' => 'Ada seragam?', 'answer' => 'Ada.', 'sort_order' => 2, 'is_published' => 1]);

        $this->assertInertia($this->get('en/tanya-jawab'), 'Situs/TanyaJawab', function (array $props): void {
            $this->assertSame('en', $props['locale']);
            $this->assertSame(['Fees' => ['Is it free?', 'Ada seragam?']], self::questionsByTopic($props));
            $this->assertStringContainsString('Yes, it is free.', $props['topics'][0]['items'][0]['html']);
            // The anchor follows the Indonesian topic, so a shared link works in every language.
            $this->assertSame('biaya', $props['topics'][0]['slug']);
        });

        $this->assertInertia($this->get('ar/tanya-jawab'), 'Situs/TanyaJawab', function (array $props): void {
            $this->assertSame('rtl', $props['dir']);
            // Untranslated questions fall back to Indonesian.
            $this->assertSame(['الرسوم' => ['هل التسجيل مجاني؟', 'Ada seragam?']], self::questionsByTopic($props));
            $this->assertStringContainsString('نعم، مجاني.', $props['topics'][0]['items'][0]['html']);
            $this->assertSame('<p>Ada.</p>', trim($props['topics'][0]['items'][1]['html']));
            $this->assertSame('biaya', $props['topics'][0]['slug']);
            $this->assertSame(lang('SitusPublik.tanyaJawab.title', [], 'ar'), $props['t']['SitusPublik']['tanyaJawab']['title']);
        });
    }

    public function testMenuLinkHiddenWhenModuleIsOff(): void
    {
        $this->seed();
        Services::injectMock('modules', new ModuleRegistry(APPPATH . 'Modules', config('Features')->core, ['Situs']));
        // Reload the routes as a request would: a switched-off module has none (D-147).
        Services::resetSingle('routes');
        Services::resetSingle('router');

        // Routes of switched-off modules are covered generically in ModuleRoutesTest.
        $this->assertInertia($this->get('/'), 'Situs/Beranda', function (array $props): void {
            $this->assertNull($props['links']['qa']);
            $this->assertNotContains(site_url('tanya-jawab'), self::chromeLinks($props));
        });
    }

    public function testPublicAnswersAreSentAsSafeHtml(): void
    {
        $this->questions->insert(['topic' => 'Keamanan', 'question' => 'Aman?', 'answer' => "Halo <script>alert(1)</script>\n\n[jahat](javascript:alert(1)) <img src=x onerror=alert(1)>", 'sort_order' => 1, 'is_published' => 1]);

        $this->assertInertia($this->get('tanya-jawab'), 'Situs/TanyaJawab', function (array $props): void {
            $html = $props['topics'][0]['items'][0]['html'];

            $this->assertStringNotContainsString('<script', $html);
            $this->assertStringNotContainsString('javascript:', $html);
            $this->assertStringNotContainsString('onerror', $html);
            $this->assertStringContainsString('Halo', $html);
        });
    }

    public function testAnswersAreRenderedSafely(): void
    {
        setting('School.name', 'SMP Contoh');
        $html = (new AnswerRenderer())->render("Halo <script>alert(1)</script> {nama_sekolah}.\n\n[jahat](javascript:alert(1)) [luar](https://example.org) [cek](/cek-status?a=1&b=2)");
        setting()->forget('School.name');

        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringContainsString('SMP Contoh', $html);
        $this->assertStringContainsString('href="https://example.org"', $html);
        $this->assertStringContainsString('href="' . esc(site_url('cek-status?a=1&b=2'), 'attr') . '"', $html);
    }

    /**
     * Runs spmb:branding directly: command() would re-discover every command
     * class, which clashes with classes other tests in the suite already loaded.
     */
    private function runBranding(string $pack): void
    {
        (new Branding(service('logger'), $this->createMock(Commands::class)))->run([$pack]);
    }

    private function makePack(string $json): string
    {
        $this->tmpDir = sys_get_temp_dir() . '/spmb-qa-' . bin2hex(random_bytes(4));
        mkdir($this->tmpDir . '/branding', 0o777, true);
        file_put_contents($this->tmpDir . '/branding/branding.json', '{"settings": {}}');
        file_put_contents($this->tmpDir . '/tanya-jawab.json', $json);

        return $this->tmpDir . '/branding';
    }

    public function testBrandingPackLoadsTheClientQuestionsOnce(): void
    {
        $pack = $this->makePack((string) file_get_contents(self::CLIENT_FILE));

        $this->runBranding($pack);
        $this->assertStringContainsString('Tanya jawab loaded', $this->getStreamFilterBuffer());

        $all    = $this->questions->ordered();
        $source = json_decode((string) file_get_contents(self::CLIENT_FILE), true)['questions'];
        $this->assertCount(count($source), $all);
        $this->assertSame(array_column($source, 'question'), array_column($all, 'question'));

        foreach ($all as $row) {
            // Anything only the school can answer stays hidden.
            $this->assertSame(SiteQuestionModel::needsSchoolInput($row) ? 0 : 1, (int) $row['is_published'], $row['question']);
        }

        $this->seeInDatabase('audit_logs', ['event' => 'created', 'subject_type' => 'site_questions']);

        // Running again keeps the school's edits.
        $first = $all[0];
        $this->questions->update((int) $first['id'], ['answer' => 'Diubah sekolah.']);
        $this->runBranding($pack);
        $this->assertStringContainsString('already has questions', $this->getStreamFilterBuffer());
        $this->assertCount(count($source), $this->questions->ordered());
        $this->seeInDatabase('site_questions', ['id' => $first['id'], 'answer' => 'Diubah sekolah.']);

        // The public page renders every published answer.
        $page = $this->get('tanya-jawab');
        $page->assertOK();
        $page->assertSee('Bagaimana cara mendaftar?');
        $page->assertDontSee('ISI SEKOLAH');
    }

    public function testBrandingPackRejectsBrokenQuestions(): void
    {
        $pack = $this->makePack('{"questions": [{"topic": "Biaya", "question": "", "answer": "x"}]}');

        $this->runBranding($pack);
        $this->assertStringContainsString('question 1 needs', $this->getStreamFilterBuffer());
        $this->assertSame(0, $this->questions->countAllResults());
    }

    public function testClientQuestionsLinkOnlyToExistingPages(): void
    {
        $data = json_decode((string) file_get_contents(self::CLIENT_FILE), true);
        $this->assertIsArray($data);
        $allowed = ['/daftar', '/persyaratan', '/jadwal', '/cek-status', '/tanya-jawab'];

        foreach ($data['questions'] as $item) {
            $this->assertNotSame('', trim($item['topic']));
            $this->assertLessThanOrEqual(200, mb_strlen($item['question']));
            preg_match_all('#\]\((/[^)\s]*)\)#', $item['answer'], $links);

            foreach ($links[1] as $link) {
                $this->assertContains(strtok($link, '?#'), $allowed, $item['question']);
            }
        }
    }
}
