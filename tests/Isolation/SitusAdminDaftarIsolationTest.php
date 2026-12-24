<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Models\User;
use App\Modules\Situs\Models\SiteNewsItem;
use App\Modules\Situs\Models\SiteQnaItem;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\StaffAccounts;

/**
 * The staff pages for questions, news items and the popup (`/admin/situs/…`, D-264) read and change only the data of
 * the host's school; the id of another school's row answers 404 and a Platform Admin session gets nothing (D-165).
 */
dataset('situs admin routes', [
    ['GET', 'tanya-jawab'],
    ['GET', 'tanya-jawab/tambah'],
    ['POST', 'tanya-jawab'],
    ['PUT', 'tanya-jawab/pengaturan'],
    ['PUT', 'tanya-jawab/urutan'],
    ['PUT', 'tanya-jawab/topik'],
    ['PUT', 'tanya-jawab/{qna}'],
    ['PUT', 'tanya-jawab/{qna}/tampil'],
    ['DELETE', 'tanya-jawab/{qna}'],
    ['GET', 'berita-singkat'],
    ['POST', 'berita-singkat'],
    ['PUT', 'berita-singkat/pengaturan'],
    ['PUT', 'berita-singkat/urutan'],
    ['PUT', 'berita-singkat/{news}'],
    ['PUT', 'berita-singkat/{news}/aktif'],
    ['DELETE', 'berita-singkat/{news}'],
    ['GET', 'popup'],
    ['PUT', 'popup'],
    ['POST', 'popup/gambar'],
    ['DELETE', 'popup/gambar'],
]);

afterEach(function (): void {
    foreach (['a', 'b'] as $key) {
        school($key);
        Storage::disk('school')->deleteDirectory('branding');
    }
});

/**
 * School A holds a question, a news item and a popup; school B holds nothing. Returns the admin of school B and the
 * ids of school A, which do not exist in school B.
 *
 * @return array{0: User, 1: int, 2: int}
 */
function situsAdminTwoSchools(): array
{
    school('b')->makeCurrent();
    SiteQnaItem::query()->forceDelete();
    SiteNewsItem::query()->forceDelete();

    school('a')->makeCurrent();
    $qna = SiteQnaItem::factory()->create(['id' => 900_001, 'topic' => 'Topik MilikSekolahA', 'question' => 'Rahasia MilikSekolahA?']);
    $news = SiteNewsItem::factory()->create(['id' => 900_002, 'text' => 'Kabar MilikSekolahA']);
    resolve(SchoolSettings::class)->set('site.popup.title', ['id' => 'Popup MilikSekolahA']);

    school('b')->makeCurrent();
    $adminB = StaffAccounts::make(SchoolRole::AdminSekolah);
    School::forgetCurrent();

    return [$adminB, $qna->id, $news->id];
}

/** @return array{0: string, 1: string, 2: string, 3: int, 4: int} everything of school A a request of school B could touch */
function situsAdminStateOfA(): array
{
    school('a')->makeCurrent();
    $settings = resolve(SchoolSettings::class);
    $state = [
        (string) json_encode(SiteQnaItem::query()->find(900_001)?->only(['topic', 'question', 'is_published', 'sort_order'])),
        (string) json_encode(SiteNewsItem::query()->find(900_002)?->only(['text', 'is_active', 'sort_order'])),
        (string) json_encode([$settings->get('site.popup.title'), $settings->get('site.popup.image'), $settings->get('site.qna.enabled'), $settings->get('site.ticker.interval_seconds')]),
        SiteQnaItem::query()->count(),
        SiteNewsItem::query()->count(),
    ];
    School::forgetCurrent();

    return $state;
}

it('shows only the school\'s own questions, news items and popup', function (string $path): void {
    [$adminB] = situsAdminTwoSchools();

    $content = (string) $this->actingAs($adminB, 'web')->get('http://b.test/admin/situs/'.$path)->assertOk()->getContent();

    expect($content)->not->toContain('MilikSekolahA');
})->with(['tanya-jawab', 'tanya-jawab/tambah', 'berita-singkat', 'popup']);

it('answers 404 for a row of another school and leaves it alone', function (string $method, string $path): void {
    [$adminB, $qna, $news] = situsAdminTwoSchools();
    $before = situsAdminStateOfA();

    $this->actingAs($adminB, 'web')
        ->json($method, 'http://b.test/admin/situs/'.strtr($path, ['{qna}' => $qna, '{news}' => $news]), ['active' => false])
        ->assertNotFound();

    expect(situsAdminStateOfA())->toBe($before);
})->with([
    ['PUT', 'tanya-jawab/{qna}'],
    ['PUT', 'tanya-jawab/{qna}/tampil'],
    ['DELETE', 'tanya-jawab/{qna}'],
    ['PUT', 'berita-singkat/{news}'],
    ['PUT', 'berita-singkat/{news}/aktif'],
    ['DELETE', 'berita-singkat/{news}'],
]);

it('writes only to the school of the host', function (): void {
    [$adminB, $qna, $news] = situsAdminTwoSchools();
    $before = situsAdminStateOfA();
    $texts = static fn (string $text): array => ['id' => $text, 'en' => '', 'ar' => ''];
    $this->actingAs($adminB, 'web');
    $base = 'http://b.test/admin/situs/';

    expect(StaffAccounts::flash($this->post($base.'tanya-jawab', ['topic' => $texts('Topik B'), 'question' => $texts('B?'), 'answer' => $texts('B.'), 'is_published' => true])))->toHaveKey('success');
    expect(StaffAccounts::flash($this->post($base.'berita-singkat', ['text' => $texts('Kabar B'), 'is_active' => true])))->toHaveKey('success');
    expect(StaffAccounts::flash($this->put($base.'tanya-jawab/pengaturan', ['enabled' => false])))->toHaveKey('success');
    expect(StaffAccounts::flash($this->put($base.'berita-singkat/pengaturan', ['enabled' => true, 'interval_seconds' => 11])))->toHaveKey('success');
    expect(StaffAccounts::flash($this->put($base.'popup', ['enabled' => true, 'title' => $texts('Popup B'), 'frequency' => 'once'])))->toHaveKey('success');
    expect(StaffAccounts::flash($this->post($base.'popup/gambar', ['file' => UploadedFile::fake()->image('b.png', 300, 200)])))->toHaveKey('success');
    expect(StaffAccounts::flash($this->delete($base.'popup/gambar')))->toHaveKey('success');

    // Ids and the topic of school A are unknown here.
    expect(StaffAccounts::flash($this->put($base.'tanya-jawab/urutan', ['ids' => [$qna]])))->toHaveKey('error');
    expect(StaffAccounts::flash($this->put($base.'berita-singkat/urutan', ['ids' => [$news]])))->toHaveKey('error');
    expect(StaffAccounts::flash($this->put($base.'tanya-jawab/topik', ['current' => 'Topik MilikSekolahA', 'topic' => $texts('Diganti')])))->toHaveKey('error');

    expect(situsAdminStateOfA())->toBe($before);
});

it('gives a Platform Admin session nothing on a school host', function (string $method, string $path): void {
    [, $qna, $news] = situsAdminTwoSchools();
    $admin = PlatformUser::factory()->create();

    $this->actingAs($admin, 'platform')
        ->json($method, 'http://a.test/admin/situs/'.strtr($path, ['{qna}' => $qna, '{news}' => $news]))
        ->assertUnauthorized();
})->with('situs admin routes');
