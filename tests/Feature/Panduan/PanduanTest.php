<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Http\Frontend\SchoolBranding;
use App\Models\User;
use App\Platform\Modules\ModuleManager;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccounts;

/**
 * The staff guide (R16, D-263): a user reads the guides of their own roles, Super Admin reads every guide, a section
 * of a module that is off is neither shown nor found, and a permission on a section hides it without that permission.
 */
beforeEach(function (): void {
    school('a');
});

/**
 * Section keys of a role's guide page as the given user sees it.
 *
 * @return list<string>
 */
function panduanSections(User $user, SchoolRole $role): array
{
    $response = test()->actingAs($user, 'web')->get('http://a.test/admin/panduan/'.$role->value)->assertOk();
    school('a');

    /** @var list<array{key: string}> $sections */
    $sections = $response->viewData('page')['props']['sections'];

    return array_column($sections, 'key');
}

/**
 * Search results of the guide index as the given user sees them.
 *
 * @return list<array{url: string, role: string, section: string, title: string, excerpt: string}>
 */
function panduanSearch(User $user, string $query): array
{
    $response = test()->actingAs($user, 'web')->get('http://a.test/admin/panduan?cari='.urlencode($query))->assertOk();
    school('a');

    return $response->viewData('page')['props']['results'];
}

it('shows each user the cards of their own roles', function (): void {
    $user = StaffAccounts::make([SchoolRole::Panitia, SchoolRole::Pimpinan]);

    $this->actingAs($user, 'web')->get('http://a.test/admin/panduan')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Panduan/Index')
            ->where('breadcrumbs', [['label' => 'Panduan']])
            ->where('readsEveryRole', false)
            ->where('own.0.key', 'panitia')
            ->where('own.1.key', 'pimpinan')
            ->where('own.1.url', '/admin/panduan/pimpinan')
            ->where('others', [])
            ->where('results', null));
});

it('opens the guide of an own role', function (): void {
    $user = StaffAccounts::make(SchoolRole::Pimpinan);

    $this->actingAs($user, 'web')->get('http://a.test/admin/panduan/pimpinan')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Panduan/Peran')
            ->where('title', 'Panduan Pimpinan')
            ->where('role.key', 'pimpinan')
            ->where('breadcrumbs.0.url', '/admin/panduan')
            ->where('breadcrumbs.1.label', 'Pimpinan')
            ->where('intro.0.title', 'Apa yang bisa Anda lakukan'));
});

it('gives 404 for the guide of another or an unknown role', function (string $peran): void {
    $user = StaffAccounts::make(SchoolRole::Pimpinan);

    $this->actingAs($user, 'web')->get('http://a.test/admin/panduan/'.$peran)->assertNotFound();
})->with(['panitia', 'admin-sekolah', 'super-admin', 'bukan-peran']);

it('lets Super Admin read every guide', function (SchoolRole $role): void {
    $user = StaffAccounts::make(SchoolRole::SuperAdmin);

    $this->actingAs($user, 'web')->get('http://a.test/admin/panduan/'.$role->value)->assertOk();
})->with(SchoolRole::cases());

it('lists the other roles for Super Admin', function (): void {
    $user = StaffAccounts::make(SchoolRole::SuperAdmin);

    $this->actingAs($user, 'web')->get('http://a.test/admin/panduan')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('readsEveryRole', true)
            ->has('own', 1)
            ->has('others', count(SchoolRole::cases()) - 1));
});

it('sends a guest to the sign-in page', function (string $path): void {
    $this->get('http://a.test'.$path)->assertRedirectContains('/masuk');
})->with(['/admin/panduan', '/admin/panduan/panitia']);

it('shows a section only to a role with its permission', function (): void {
    $panitia = panduanSections(StaffAccounts::make(SchoolRole::Panitia), SchoolRole::Panitia);
    $pimpinan = panduanSections(StaffAccounts::make(SchoolRole::Pimpinan), SchoolRole::Pimpinan);

    expect($panitia)->toContain('profil', 'pendaftar-daftar', 'pendaftar-ubah', 'berkas-periksa', 'kartu-cetak', 'panduan-memakai')
        ->not->toContain('pendaftar-hapus', 'pengaturan-sekolah', 'statistik-pendaftar')
        ->and($pimpinan)->toContain('pendaftar-daftar')
        ->not->toContain('pendaftar-ubah', 'berkas-periksa', 'kartu-cetak');
});

it('shows the test guides to the roles that do the work, and only while the test module is on', function (): void {
    resolve(ModuleManager::class)->enable('tes');
    $sections = fn (SchoolRole $role): array => panduanSections(StaffAccounts::make($role), $role);

    foreach ([SchoolRole::PetugasTes, SchoolRole::Panitia] as $role) {
        expect($sections($role))->toContain('tes-kehadiran', 'tes-peserta', 'tes-nilai')
            ->not->toContain('tes-jadwal', 'tes-pengaturan', 'tes-komponen', 'tes-persetujuan');
    }

    expect($sections(SchoolRole::AdminSekolah))->toContain('tes-kehadiran', 'tes-peserta', 'tes-jadwal', 'tes-pengaturan', 'tes-komponen', 'tes-nilai', 'tes-persetujuan')
        ->and($sections(SchoolRole::Bendahara))->not->toContain('tes-kehadiran', 'tes-peserta', 'tes-jadwal', 'tes-pengaturan', 'tes-komponen', 'tes-nilai', 'tes-persetujuan');

    resolve(ModuleManager::class)->disable('tes');

    expect($sections(SchoolRole::PetugasTes))->not->toContain('tes-kehadiran', 'tes-peserta');
});

it('finds how to record attendance for a Petugas Tes', function (): void {
    resolve(ModuleManager::class)->enable('tes');
    $user = StaffAccounts::make(SchoolRole::PetugasTes);

    expect(array_column(panduanSearch($user, 'pemindai USB'), 'title'))->toContain('Mencatat peserta yang datang')
        ->and(array_column(panduanSearch($user, 'Tandai Sisanya'), 'title'))->toContain('Menandai peserta yang tidak datang');
});

it('links the score guides only to pages the reader can open', function (SchoolRole $role): void {
    resolve(ModuleManager::class)->enable('tes');
    $user = StaffAccounts::make($role);
    $props = $this->actingAs($user, 'web')->get('http://a.test/admin/panduan/'.$role->value)->assertOk()->viewData('page')['props'];
    school('a');
    $scores = array_filter($props['sections'], static fn (array $section): bool => in_array($section['key'], ['tes-komponen', 'tes-nilai', 'tes-persetujuan'], true));
    $html = implode('', array_column(array_merge(...array_column($scores, 'parts')), 'html'));
    preg_match_all('#href="(/[^"]*)"#', $html, $links);

    expect($links[1])->not->toBeEmpty()->and($html)->not->toContain('route:');

    foreach (array_unique($links[1]) as $link) {
        $this->get('http://a.test'.$link)->assertOk();
    }
})->with([SchoolRole::PetugasTes, SchoolRole::Panitia, SchoolRole::AdminSekolah]);

it('finds how to enter and approve test scores', function (): void {
    resolve(ModuleManager::class)->enable('tes');

    expect(array_column(panduanSearch(StaffAccounts::make(SchoolRole::PetugasTes), 'simpan draf'), 'title'))->toContain('Mengisi nilai')
        ->and(array_column(panduanSearch(StaffAccounts::make(SchoolRole::AdminSekolah), 'catatan panitia'), 'title'))->toContain('Menulis catatan panitia');
});

it('reads the guide of a role as that role, also for Super Admin', function (): void {
    $super = StaffAccounts::make(SchoolRole::SuperAdmin);

    expect(panduanSections($super, SchoolRole::Pimpinan))->not->toContain('pendaftar-ubah')
        ->and(panduanSections($super, SchoolRole::SuperAdmin))->toContain('pengaturan-sistem', 'keamanan', 'pendaftar-hapus');
});

it('hides the section and the search hits of a module that is off', function (): void {
    $user = StaffAccounts::make(SchoolRole::Panitia);

    expect(panduanSections($user, SchoolRole::Panitia))->toContain('kartu-cetak')
        ->and(array_column(panduanSearch($user, 'kartu hilang'), 'section'))->toContain('Kartu pendaftaran');

    resolve(ModuleManager::class)->disable('kartu');

    expect(panduanSections($user, SchoolRole::Panitia))->not->toContain('kartu-cetak')
        ->and(array_column(panduanSearch($user, 'kartu hilang'), 'section'))->not->toContain('Kartu pendaftaran');
});

it('finds parts of own guides and links them to their anchors', function (): void {
    $user = StaffAccounts::make(SchoolRole::AdminSekolah);
    $results = panduanSearch($user, 'kata sandi');

    expect($results)->not->toBeEmpty()
        ->and($results[0]['url'])->toStartWith('/admin/panduan/admin-sekolah#')
        ->and(array_column($results, 'title'))->toContain('Mengganti kata sandi')
        ->and(panduanSearch($user, 'zzzz tidak ada'))->toBe([]);
});

it('never searches the guides of other roles', function (): void {
    $user = StaffAccounts::make(SchoolRole::Pimpinan);

    expect(array_column(panduanSearch($user, 'formulir cadangan'), 'url'))->each->not->toContain('/panitia');
});

it('fills the school name and keeps anchors unique on the page', function (): void {
    $response = $this->actingAs(StaffAccounts::make(SchoolRole::AdminSekolah), 'web')
        ->get('http://a.test/admin/panduan/admin-sekolah')->assertOk();

    /** @var array{intro: list<array{id: string, html: string}>, sections: list<array{parts: list<array{id: string, html: string}>}>} $props */
    $props = $response->viewData('page')['props'];
    $parts = [...$props['intro'], ...array_merge(...array_column($props['sections'], 'parts'))];
    $html = implode('', array_column($parts, 'html'));
    $ids = array_column($parts, 'id');

    school('a');
    expect($html)->toContain(e(SchoolBranding::current()->name()))
        ->not->toContain('{nama_sekolah}')
        ->not->toContain('route:')
        ->and($ids)->toBe(array_values(array_unique($ids)));
});
