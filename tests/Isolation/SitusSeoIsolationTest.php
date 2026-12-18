<?php

declare(strict_types=1);

use App\Central\Models\School;

/**
 * SEO routes of a school host (sitemap.xml, robots.txt, share image; D-149, D-235) name only that host's pages.
 */
it('lists only the host school in sitemap.xml and robots.txt', function (): void {
    school('a', makeCurrent: false);
    school('b', makeCurrent: false);

    foreach (['a', 'b'] as $key) {
        $other = $key === 'a' ? 'b' : 'a';

        $this->get('http://'.$key.'.test/sitemap.xml')
            ->assertOk()
            ->assertSee('http://'.$key.'.test', false)
            ->assertDontSee($other.'.test', false);

        $this->get('http://'.$key.'.test/robots.txt')
            ->assertOk()
            ->assertSee('http://'.$key.'.test/sitemap.xml', false)
            ->assertDontSee($other.'.test', false);

        expect(School::current())->toBeNull();
    }
});
