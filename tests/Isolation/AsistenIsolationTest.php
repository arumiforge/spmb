<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Modules\Asisten\Jobs\PruneQuestions;
use App\Modules\Asisten\Models\AsistenQuestion;
use App\Platform\Settings\Contracts\SchoolSettings;
use Database\Factories\SiteQnaItemFactory;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Asisten\FakeAiConnector;

/** Tanya Asisten answers, counts, chats and logs per school (D-165, D-278…D-281). */
beforeEach(function (): void {
    foreach (['a', 'b'] as $key) {
        school($key)->makeCurrent();

        foreach (['asisten.widget_enabled' => true, 'asisten.ai_enabled' => true, 'site.qna.enabled' => true, 'asisten.visitor_daily_limit' => 1, 'school.languages' => ['id', 'en', 'ar']] as $name => $value) {
            resolve(SchoolSettings::class)->set($name, $value);
        }

        SiteQnaItemFactory::new()->create(['question' => 'Berapa biaya pendaftaran?', 'answer' => 'Biaya sekolah '.$key]);
    }

    School::forgetCurrent();
    $this->fake = FakeAiConnector::on();
});

/** @return list<string> */
function questionsOf(string $key): array
{
    school($key)->makeCurrent();
    $questions = AsistenQuestion::query()->orderBy('id')->pluck('question')->all();
    School::forgetCurrent();

    return $questions;
}

it('answers and logs only in the school that was asked', function (string $prefix): void {
    $this->post('http://b.test'.$prefix.'/asisten/tanya', ['question' => 'berapa biaya pendaftaran?'])->assertOk()->assertJson(['kind' => 'qna'])->assertDontSee('sekolah a');

    expect(questionsOf('a'))->toBe([])->and(questionsOf('b'))->toBe(['berapa biaya pendaftaran?']);
})->with(['', '/en', '/ar']);

it('counts a quick choice only in its own school', function (string $prefix): void {
    $this->post('http://b.test'.$prefix.'/asisten/pilihan', ['id' => 'bawaan-biaya'])->assertOk();

    expect(questionsOf('a'))->toBe([])->and(questionsOf('b'))->toHaveCount(1);
})->with(['', '/en', '/ar']);

it('keeps limits, chats and AI content apart', function (): void {
    $chat = $this->post('http://a.test/asisten/tanya', ['question' => 'ada asrama rahasia?'])->assertJson(['kind' => 'ai'])->json('conversation');
    $this->post('http://a.test/asisten/tanya', ['question' => 'ada kolam renang?'])->assertJson(['kind' => 'limit']);
    $this->post('http://b.test/asisten/tanya', ['question' => 'ada kolam renang?', 'conversation' => $chat])->assertJson(['kind' => 'ai']);

    $call = $this->fake->calls[1];
    expect($call['messages'])->toHaveCount(1)
        ->and($call['system'])->toContain('Biaya sekolah b')->not->toContain('Biaya sekolah a');
});

it('prunes only the current school', function (): void {
    foreach (['a', 'b'] as $key) {
        school($key)->makeCurrent();
        AsistenQuestion::query()->toBase()->insert(['question' => 'lama', 'question_key' => 'lama', 'answered_by' => 'none', 'created_at' => now()->subYears(2)]);
        DB::connection('tenant')->table('asisten_usage')->insert(['date' => now()->subYear()->toDateString(), 'visitor' => '_site', 'ai_count' => 1]);
    }

    school('a')->makeCurrent();
    dispatch_sync(new PruneQuestions);
    School::forgetCurrent();

    expect(questionsOf('a'))->toBe([])->and(questionsOf('b'))->toBe(['lama']);
});
