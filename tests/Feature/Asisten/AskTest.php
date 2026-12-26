<?php

declare(strict_types=1);

use App\Modules\Asisten\Enums\AnswerKind;
use App\Modules\Asisten\Jobs\PruneQuestions;
use App\Modules\Asisten\Models\AsistenQuestion;
use App\Modules\Asisten\Support\UsageLimiter;
use App\Platform\Plans\Models\Plan;
use App\Platform\Plans\PlanLimitKey;
use App\Platform\Plans\PlanPeriod;
use App\Platform\Settings\Contracts\SchoolSettings;
use Database\Factories\SiteQnaItemFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Asisten\FakeAiConnector;

/** The widget's endpoints (D-110, D-279…D-281). No test calls a real AI service. */
beforeEach(function (): void {
    $this->school = school('a');

    foreach (['asisten.widget_enabled' => true, 'asisten.ai_enabled' => true, 'site.qna.enabled' => true, 'school.languages' => ['id', 'en', 'ar']] as $key => $value) {
        resolve(SchoolSettings::class)->set($key, $value);
    }

    SiteQnaItemFactory::new()->create(['question' => 'Berapa biaya pendaftaran?', 'answer' => 'Tidak dipungut biaya.', 'question_en' => 'How much is the registration fee?', 'answer_en' => 'It is free.']);
});

/**
 * @param  array<string, mixed>  $extra
 */
function ask(string $question, array $extra = [], string $prefix = '', string $agent = 'Uji/1', string $ip = '10.0.0.1'): TestResponse
{
    return test()->withServerVariables(['REMOTE_ADDR' => $ip])->withHeader('User-Agent', $agent)
        ->post('http://a.test'.$prefix.'/asisten/tanya', ['question' => $question, ...$extra]);
}

function lastKind(): ?AnswerKind
{
    test()->school->makeCurrent();

    return AsistenQuestion::query()->latest('id')->first()?->answered_by;
}

function siteCount(): int
{
    test()->school->makeCurrent();

    return (int) DB::connection('tenant')->table('asisten_usage')->where('visitor', UsageLimiter::SITE)->value('ai_count');
}

function planWithAnswers(int $limit): void
{
    $plan = Plan::query()->create(['code' => 'uji', 'name' => 'Uji', 'price' => 0, 'period' => PlanPeriod::AcademicYear]);
    $plan->setLimit(PlanLimitKey::AiAnswersPerDay, $limit);
    test()->school->forceFill(['plan_id' => $plan->id])->save();
}

it('answers from Tanya Jawab first, in the page language, without the AI', function (): void {
    $fake = FakeAiConnector::on();

    ask('berapa biayanya?')->assertOk()->assertJson(['kind' => 'qna', 'text' => 'Tidak dipungut biaya.', 'canAskAi' => true])
        ->assertJsonPath('source.title', 'Berapa biaya pendaftaran?');
    ask('registration fee', prefix: '/en')->assertOk()->assertJson(['kind' => 'qna', 'text' => 'It is free.']);

    expect($fake->calls)->toBe([])->and(siteCount())->toBe(0)->and(lastKind())->toBe(AnswerKind::Qna);
});

it('asks the AI last, or when the visitor asks for it', function (): void {
    $fake = FakeAiConnector::on();

    ask('apakah ada asrama?')->assertOk()->assertJson(['kind' => 'ai', 'text' => 'Silakan lihat [Jadwal](/jadwal).', 'showWhatsapp' => false]);
    ask('berapa biayanya?', ['ai' => true])->assertOk()->assertJson(['kind' => 'ai']);

    expect($fake->calls)->toHaveCount(2)->and(siteCount())->toBe(2);
});

it('starts no session and sets no cookie', function (): void {
    $response = ask('berapa biayanya?')->assertOk();

    expect($response->headers->getCookies())->toBe([]);
});

it('masks personal data before sending and storing', function (): void {
    $fake = FakeAiConnector::on();

    ask('NIK 3319012345678901 dan ibu@contoh.id sudah terdaftar di asrama?')->assertOk()->assertJson(['masked' => true]);

    $sent = json_encode($fake->calls);
    $this->school->makeCurrent();
    $stored = AsistenQuestion::query()->sole();

    expect($sent)->not->toContain('3319012345678901')->not->toContain('ibu@contoh.id')
        ->and($stored->question)->not->toContain('3319012345678901')->not->toContain('ibu@contoh.id')
        ->and($stored->question_key)->not->toContain('3319012345678901');
});

it('sends to the committee when the AI does not know', function (): void {
    FakeAiConnector::on()->text = 'Saya belum tahu. [[TANYA_PANITIA]]';

    ask('apakah ada asrama?')->assertOk()->assertJson(['kind' => 'ai_unknown', 'text' => 'Saya belum tahu.', 'showWhatsapp' => true]);
});

it('keeps the chat on the server and ignores an unknown one', function (): void {
    $fake = FakeAiConnector::on();
    $foreign = '6f1c2a52-7f0e-4d0c-9a9b-0d8f2f9f7a11';

    $chat = ask('apakah ada asrama?', ['conversation' => $foreign])->assertOk()->json('conversation');
    ask('kalau antar jemput?', ['conversation' => $chat])->assertOk()->assertJson(['conversation' => $chat]);

    expect($chat)->not->toBe($foreign)
        ->and(array_column($fake->calls[1]['messages'], 'content'))->toBe(['apakah ada asrama?', 'Silakan lihat [Jadwal](/jadwal).', 'kalau antar jemput?']);
});

it('tells the AI only public content of the school', function (): void {
    $fake = FakeAiConnector::on();
    ask('apakah ada asrama?')->assertOk();

    expect($fake->calls[0]['system'])->toContain('Berapa biaya pendaftaran?')->toContain('Answer only questions about admission')->toContain('Bahasa Indonesia');
});

it('stops AI answers at the visitor limit but keeps the search', function (): void {
    $fake = FakeAiConnector::on();
    resolve(SchoolSettings::class)->set('asisten.visitor_daily_limit', 2);

    ask('apakah ada asrama?')->assertJson(['kind' => 'ai']);
    ask('apakah ada kolam renang?')->assertJson(['kind' => 'ai']);
    ask('apakah ada antar jemput?')->assertOk()->assertJson(['kind' => 'limit', 'showWhatsapp' => true]);
    ask('berapa biayanya?')->assertJson(['kind' => 'qna']);
    ask('apakah ada asrama?', agent: 'Lain/2', ip: '10.0.0.2')->assertJson(['kind' => 'ai']);

    expect($fake->calls)->toHaveCount(3)->and(siteCount())->toBe(3);
});

it('stops AI answers at the number of the plan, for every visitor', function (): void {
    $fake = FakeAiConnector::on();
    planWithAnswers(1);

    ask('apakah ada asrama?')->assertJson(['kind' => 'ai']);
    ask('apakah ada asrama?', agent: 'Lain/2', ip: '10.0.0.2')->assertJson(['kind' => 'limit']);
    $this->post('http://a.test/asisten/pilihan', ['id' => 'bawaan-biaya'])->assertOk()->assertJson(['kind' => 'choice']);

    expect($fake->calls)->toHaveCount(1)->and(siteCount())->toBe(1);
});

it('gives the count back when the AI fails', function (): void {
    FakeAiConnector::on()->failing = ['Utama' => 'mati'];

    ask('apakah ada asrama?')->assertOk()->assertJson(['kind' => 'error', 'showWhatsapp' => true]);

    expect(siteCount())->toBe(0)->and(lastKind())->toBe(AnswerKind::Error);
});

it('sends to the committee when AI answers are off', function (): void {
    $fake = FakeAiConnector::on();
    resolve(SchoolSettings::class)->set('asisten.ai_enabled', false);

    ask('apakah ada asrama?', ['ai' => true])->assertOk()->assertJson(['kind' => 'none', 'showWhatsapp' => true]);
    expect($fake->calls)->toBe([]);
});

it('slows down a visitor who asks too fast', function (): void {
    foreach (range(1, 6) as $_) {
        ask('berapa biayanya?')->assertOk();
    }

    ask('berapa biayanya?')->assertTooManyRequests();
});

it('refuses long questions, other websites and a widget that is off', function (): void {
    ask(str_repeat('a', 301))->assertUnprocessable();
    $this->withHeader('Sec-Fetch-Site', 'cross-site');
    ask('berapa biayanya?')->assertForbidden();
    $this->withHeader('Sec-Fetch-Site', 'same-origin');
    $this->school->makeCurrent();
    resolve(SchoolSettings::class)->set('asisten.widget_enabled', false);
    ask('berapa biayanya?')->assertNotFound();
});

it('counts quick choices and refuses unknown ones', function (): void {
    $this->post('http://a.test/ar/asisten/pilihan', ['id' => 'bawaan-biaya'])->assertOk()->assertJson(['kind' => 'choice', 'text' => __('Asisten.choices.feesAnswer', [], 'ar')]);
    expect(lastKind())->toBe(AnswerKind::Choice);
    $this->post('http://a.test/asisten/pilihan', ['id' => 'tidak-ada'])->assertNotFound();
});

it('deletes old questions after the days of the setting', function (): void {
    resolve(SchoolSettings::class)->set('asisten.retention_days', 30);

    foreach ([31, 29] as $days) {
        AsistenQuestion::query()->toBase()->insert(['question' => 'q'.$days, 'question_key' => 'q', 'answered_by' => 'none', 'created_at' => now()->subDays($days)]);
    }

    DB::connection('tenant')->table('asisten_usage')->insert(['date' => now()->subDays(40)->toDateString(), 'visitor' => UsageLimiter::SITE, 'ai_count' => 3]);
    dispatch_sync(new PruneQuestions);

    expect(AsistenQuestion::query()->pluck('question')->all())->toBe(['q29'])
        ->and(DB::connection('tenant')->table('asisten_usage')->count())->toBe(0);
});
