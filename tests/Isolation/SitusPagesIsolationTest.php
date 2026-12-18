<?php

declare(strict_types=1);

use App\Central\Models\School;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Public pages of Situs (requirements, schedule, questions and answers, guide for applicants; D-235) show the school
 * of the host and nothing of the previous request's school, in every language.
 */
it('shows each school its own public pages', function (): void {
    $this->withoutVite();
    schoolSetting('a', 'school.languages', ['id', 'en', 'ar']);
    schoolSetting('b', 'school.languages', ['id', 'en', 'ar']);
    schoolSetting('a', 'site.qna.enabled', true);
    schoolSetting('b', 'site.qna.enabled', true);

    foreach (['persyaratan', 'en/jadwal', 'ar/tanya-jawab', 'panduan-pendaftaran'] as $path) {
        foreach (['a' => 'Sekolah A', 'b' => 'Sekolah B'] as $key => $name) {
            $this->get('http://'.$key.'.test/'.$path)
                ->assertOk()
                ->assertDontSee($key === 'a' ? 'Sekolah B' : 'Sekolah A')
                ->assertInertia(fn (Assert $page): Assert => $page->where('school.name', $name)->etc());

            expect(School::current())->toBeNull();
        }
    }
});
