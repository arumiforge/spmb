<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Modules\Asisten\Enums\AnswerKind;
use App\Platform\Modules\ModuleManager;
use Inertia\Testing\AssertableInertia;

require_once __DIR__.'/Support.php';

/** The question log of Tanya Asisten (`/admin/asisten/pertanyaan`, D-110). */
const PERTANYAAN_URL = 'http://a.test/admin/asisten/pertanyaan';

beforeEach(function (): void {
    $school = school('a');
    $this->admin = asistenStaff();
    $school->makeCurrent();
    asistenAsked('Ada asrama?', AnswerKind::None);
    asistenAsked('ada asrama', AnswerKind::AiUnknown, now()->addMinute());
    asistenAsked('Kapan tes?', AnswerKind::Qna);
    asistenAsked('Kapan tes?', AnswerKind::Qna);
    asistenAsked('kapan tes', AnswerKind::Qna);
    asistenAsked('Ada diskon 50%?', AnswerKind::Ai, locale: 'en');
    asistenAsked('Cara daftar', AnswerKind::Choice);
    asistenAsked('Pertanyaan lama', AnswerKind::None, now()->subDays(40));
});

it('shows totals, the most asked open questions and the newest ones, without anything about the visitor', function (): void {
    $response = $this->actingAs($this->admin, 'web')->get(PERTANYAAN_URL)->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Asisten/Pertanyaan')
            ->where('range', '30')->where('top', 'belum')->where('recorded', true)->where('retentionDays', 180)
            ->where('abilities', ['qna' => true])
            ->where('totals', ['choice' => 1, 'qna' => 3, 'ai' => 1, 'ai_unknown' => 1, 'none' => 1, 'limit' => 0, 'error' => 0])
            ->where('mostAsked.0', ['key' => 'ada asrama', 'question' => 'ada asrama', 'count' => 2, 'kind' => 'ai_unknown'])
            ->count('mostAsked', 2)
            ->where('questions.meta.total', 7)
            ->where('questions.data.0.question', 'ada asrama')
            ->etc());

    expect(array_keys($response->inertiaPage()['props']['questions']['data'][0]))->toBe(['id', 'question', 'kind', 'locale', 'at']);
});

it('changes the period and shows every question asked often', function (): void {
    $this->actingAs($this->admin, 'web')->get(PERTANYAAN_URL.'?rentang=semua&sering=semua')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('totals.none', 2)
            ->where('mostAsked.0.count', 3)->where('mostAsked.0.kind', 'qna')
            ->where('questions.meta.total', 8)->etc());

    $this->get(PERTANYAAN_URL.'?rentang=9999&sering=x')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('range', '30')->where('top', 'belum')->etc());
});

it('searches and filters the list', function (string $query, int $total): void {
    $this->actingAs($this->admin, 'web')->get(PERTANYAAN_URL.'?rentang=semua&'.$query)->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('questions.meta.total', $total)->etc());
})->with([
    'a word' => ['q=ASRAMA', 2],
    'a percent sign as text' => ['q=50%25', 1],
    'only a percent sign' => ['q=%25', 1],
    'a kind' => ['filter[jenis]=qna', 3],
    'kind and word' => ['filter[jenis]=none&q=asrama', 1],
    'an unknown kind' => ['filter[jenis]=asing', 8],
]);

it('spreads the list over pages', function (): void {
    school('a')->makeCurrent();
    foreach (range(1, 25) as $number) {
        asistenAsked('Pertanyaan '.$number, AnswerKind::None);
    }

    $this->actingAs($this->admin, 'web')->get(PERTANYAAN_URL.'?per_page=25&page=2')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('questions.meta.lastPage', 2)->where('questions.meta.total', 32)->count('questions.data', 7)->etc());
});

it('offers Tanya Jawab only while the website module is on', function (): void {
    school('a')->makeCurrent();
    resolve(ModuleManager::class)->disable('situs');

    $this->actingAs($this->admin, 'web')->get(PERTANYAAN_URL)
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('abilities', ['qna' => false])->etc());
});

it('is for staff with the permission', function (): void {
    $this->actingAs(asistenStaff(SchoolRole::Panitia), 'web')->get(PERTANYAAN_URL)->assertForbidden();
});
