<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Modules\Pengumuman\Models\Announcement;
use App\Platform\Modules\ModuleManager;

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
