<?php

declare(strict_types=1);

/**
 * sitemap.xml (D-149, D-235): home and the Situs pages of the host's school, in each of its languages with hreflang
 * alternates; the Q&A page only while it is switched on.
 */
dataset('schools', ['a', 'b']);

it('lists the public pages of the host school in its languages', function (string $key): void {
    schoolSetting($key, 'school.languages', ['id', 'en', 'ar']);

    $response = $this->get('http://'.$key.'.test/sitemap.xml')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee('<loc>http://'.$key.'.test/</loc>', false)
        ->assertSee('<loc>http://'.$key.'.test/persyaratan</loc>', false)
        ->assertSee('<loc>http://'.$key.'.test/en/jadwal</loc>', false)
        ->assertSee('<loc>http://'.$key.'.test/panduan-pendaftaran</loc>', false)
        ->assertSee('hreflang="x-default"', false)
        ->assertDontSee('tanya-jawab', false)
        ->assertDontSee('masuk', false);

    expect(simplexml_load_string((string) $response->getContent()))->not->toBeFalse();
})->with('schools');

it('adds the Q&A page once it is switched on', function (string $key): void {
    schoolSetting($key, 'site.qna.enabled', true);

    $this->get('http://'.$key.'.test/sitemap.xml')
        ->assertOk()
        ->assertSee('<loc>http://'.$key.'.test/tanya-jawab</loc>', false);
})->with('schools');

it('leaves out the other languages when the school uses only Indonesian (the default)', function (string $key): void {
    school($key, makeCurrent: false);

    $this->get('http://'.$key.'.test/sitemap.xml')
        ->assertOk()
        ->assertSee('<loc>http://'.$key.'.test/jadwal</loc>', false)
        ->assertDontSee('/en/', false)
        ->assertDontSee('xhtml:link rel', false);
})->with('schools');
