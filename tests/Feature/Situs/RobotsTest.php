<?php

declare(strict_types=1);

use App\Central\Models\School;

/**
 * robots.txt (D-149, D-235): allow and point to the sitemap on the primary host in production; disallow everything
 * elsewhere. Never names admin paths.
 */
dataset('schools', ['a', 'b']);

it('blocks crawlers outside production', function (string $key): void {
    school($key, makeCurrent: false);

    $this->get('http://'.$key.'.test/robots.txt')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertSee("User-agent: *\nDisallow: /", false)
        ->assertDontSee('Sitemap:', false);
})->with('schools');

it('allows crawlers and names the sitemap on the primary host in production', function (string $key): void {
    school($key)->domains()->create(['host' => $key.'-lain.test', 'is_primary' => false]);
    School::forgetCurrent();
    app()['env'] = 'production';

    $this->get('http://'.$key.'.test/robots.txt')
        ->assertOk()
        ->assertSee("Allow: /\n", false)
        ->assertSee('Sitemap: http://'.$key.'.test/sitemap.xml', false)
        ->assertDontSee('masuk', false)
        ->assertDontSee('admin', false);

    $this->get('http://'.$key.'-lain.test/robots.txt')
        ->assertOk()
        ->assertSee('Disallow: /', false)
        ->assertDontSee('Sitemap:', false);
})->with('schools');
