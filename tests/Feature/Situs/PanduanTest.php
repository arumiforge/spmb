<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia;

/**
 * /panduan-pendaftaran (R10, D-235): the registration guide links to the requirements, the schedule, the form and
 * the Q&A only when those pages exist.
 */
dataset('schools', ['a', 'b']);

it('links the pages that exist', function (string $key): void {
    school($key, makeCurrent: false);

    $this->get('http://'.$key.'.test/panduan-pendaftaran')
        ->assertOk()
        ->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Situs/PanduanPendaftaran')
            ->where('guide.requirementsUrl', '/persyaratan')
            ->where('guide.scheduleUrl', '/jadwal')
            // The form is R11's `daftar` route; the Q&A is off by default.
            ->where('guide.registerUrl', '/daftar')
            ->where('guide.qnaUrl', null)
            ->where('t.SitusPanduan.title', trans('SitusPanduan.title', [], 'id'))
            ->where('seo.title', trans('SitusSeo.pages.panduan.title', [], 'id')));
})->with('schools');

it('links the Q&A once it is switched on, in the page language', function (string $key): void {
    schoolSetting($key, 'school.languages', ['id', 'en', 'ar']);
    schoolSetting($key, 'site.qna.enabled', true);

    $this->get('http://'.$key.'.test/ar/panduan-pendaftaran')
        ->assertOk()
        ->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
            ->where('guide.qnaUrl', '/ar/tanya-jawab')
            ->where('guide.scheduleUrl', '/ar/jadwal')
            ->where('t.SitusPanduan.title', trans('SitusPanduan.title', [], 'ar')));
})->with('schools');
