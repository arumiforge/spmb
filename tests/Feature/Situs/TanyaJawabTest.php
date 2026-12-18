<?php

declare(strict_types=1);

use App\Modules\Situs\Models\SiteQnaItem;
use Inertia\Testing\AssertableInertia;

/**
 * /tanya-jawab (D-072, D-235): published questions grouped by topic, translated with Indonesian as fallback, with a
 * FAQPage JSON-LD; 404 while `site.qna.enabled` is off.
 */
dataset('schools', ['a', 'b']);

it('is not found while the Q&A is switched off', function (string $key): void {
    school($key, makeCurrent: false);

    $this->get('http://'.$key.'.test/tanya-jawab')->assertNotFound();
})->with('schools');

it('groups the published questions by topic', function (string $key): void {
    schoolSetting($key, 'site.qna.enabled', true);
    school($key);
    SiteQnaItem::factory()->create(['topic' => 'Biaya', 'question' => 'Berapa biaya '.$key.'?', 'answer' => 'Gratis.', 'sort_order' => 1]);
    SiteQnaItem::factory()->create(['sort_order' => 2]);
    SiteQnaItem::factory()->create(['topic' => 'Biaya', 'question' => 'Ada cicilan?', 'sort_order' => 3]);
    SiteQnaItem::factory()->hidden()->create(['question' => 'Draf']);

    $this->get('http://'.$key.'.test/tanya-jawab')
        ->assertOk()
        ->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Situs/TanyaJawab')
            ->has('qna.topics', 2)
            ->where('qna.topics.0.title', 'Biaya')
            ->where('qna.topics.0.anchor', 'topik-biaya')
            ->has('qna.topics.0.items', 2)
            ->where('qna.topics.0.items.0.question', 'Berapa biaya '.$key.'?')
            ->where('qna.topics.1.title', 'Pendaftaran')
            ->where('qna.requirementsUrl', '/persyaratan')
            ->where('qna.faqJsonLd', static function (string $json) use ($key): bool {
                $data = json_decode($json, true);

                return $data['@type'] === 'FAQPage'
                    && count($data['mainEntity']) === 3
                    && $data['mainEntity'][0]['name'] === 'Berapa biaya '.$key.'?';
            }))
        ->assertDontSee('Draf');
})->with('schools');

it('shows the questions in the page language, Indonesian when not translated', function (string $key): void {
    schoolSetting($key, 'school.languages', ['id', 'en', 'ar']);
    schoolSetting($key, 'site.qna.enabled', true);
    school($key);
    SiteQnaItem::factory()->create();

    $this->get('http://'.$key.'.test/en/tanya-jawab')
        ->assertOk()
        ->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
            ->where('qna.topics.0.title', 'Registration')
            ->where('qna.topics.0.items.0.question', 'When does registration open?')
            ->where('qna.requirementsUrl', '/en/persyaratan'));

    $this->get('http://'.$key.'.test/ar/tanya-jawab')
        ->assertOk()
        ->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
            ->where('qna.topics.0.items.0.question', 'Kapan pendaftaran dibuka?'));
})->with('schools');

it('shows an empty page without questions', function (string $key): void {
    schoolSetting($key, 'site.qna.enabled', true);

    $this->get('http://'.$key.'.test/tanya-jawab')
        ->assertOk()
        ->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
            ->has('qna.topics', 0)
            ->where('qna.faqJsonLd', null)
            ->where('seo.title', trans('SitusSeo.pages.tanya-jawab.title', [], 'id')));
})->with('schools');
