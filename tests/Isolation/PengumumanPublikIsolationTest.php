<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Modules\Pengumuman\Models\Announcement;
use App\Platform\Modules\ModuleManager;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * The public announcement pages (R17) read the school of the host only.
 */

it('never opens the announcement of another school', function (string $prefix): void {
    school('b');
    resolve(ModuleManager::class)->enable('pengumuman');
    $foreign = Announcement::factory()->live()->create();
    school('a');
    resolve(ModuleManager::class)->enable('pengumuman');
    schoolSetting('a', 'school.languages', ['id', 'en', 'ar']);
    School::forgetCurrent();

    $this->get('http://a.test'.$prefix.'/pengumuman/'.$foreign->slug)->assertNotFound();
})->with(['id' => '', 'en' => '/en', 'ar' => '/ar']);

it('never lists the announcements of another school, nor opens its menu entry for them', function (string $prefix): void {
    school('b');
    resolve(ModuleManager::class)->enable('pengumuman');
    Announcement::factory()->live()->create(['title' => ['id' => 'Kabar MilikSekolahB']]);
    school('a');
    resolve(ModuleManager::class)->enable('pengumuman');
    schoolSetting('a', 'school.languages', ['id', 'en', 'ar']);
    School::forgetCurrent();

    $this->get('http://a.test'.$prefix.'/pengumuman')->assertOk()
        ->assertDontSee('MilikSekolahB')
        ->assertInertia(fn (Assert $page): Assert => $page->where('list.items', [])
            ->where('site.nav', static fn ($nav): bool => collect($nav)->pluck('url')->doesntContain($prefix.'/pengumuman')));
    $this->get('http://a.test/sitemap.xml')->assertOk()->assertDontSee('/pengumuman');

    school('b')->makeCurrent();
    schoolSetting('b', 'school.languages', ['id', 'en', 'ar']);
    School::forgetCurrent();
    $this->get('http://b.test'.$prefix.'/pengumuman')->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page->has('list.items', 1)->where('list.items.0.title', 'Kabar MilikSekolahB'));
})->with(['id' => '', 'en' => '/en', 'ar' => '/ar']);
