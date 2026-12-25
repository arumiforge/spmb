<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Situs\Models\SiteQnaItem;
use App\Platform\Settings\Contracts\SchoolSettings;
use Tests\Support\StaffAccounts;

require_once __DIR__.'/Support.php';

const QNA_ADMIN = 'http://a.test/admin/situs/tanya-jawab';

beforeEach(function (): void {
    School::forgetCurrent();
});

/** @param  array<string, mixed>  $attributes */
function qnaRow(array $attributes = []): SiteQnaItem
{
    return inSchoolA(static fn (): SiteQnaItem => SiteQnaItem::factory()->create($attributes));
}

it('lists every question, hidden ones too, in the saved order', function (string $preset): void {
    situsAdmin($this, $preset);
    qnaRow(['question' => 'Kedua?', 'sort_order' => 2]);
    inSchoolA(static fn () => SiteQnaItem::factory()->hidden()->create(['question' => 'Pertama?', 'sort_order' => 1]));

    $this->get(QNA_ADMIN)->assertOk()->assertInertia(fn ($page) => $page
        ->has('items', 2)
        ->where('items.0.question', 'Pertama?')
        ->where('items.0.isPublished', false)
        ->where('items.1.questionEn', 'When does registration open?')
        ->where('adding', false)
        ->has('settings.values.enabled'));

    $this->get(QNA_ADMIN.'/tambah')->assertOk()->assertInertia(fn ($page) => $page
        ->component('Situs/Staff/TanyaJawab')
        ->where('adding', true));
})->with(['umum', 'demo']);

it('adds a question at the end and shows it on the website', function (string $preset): void {
    situsAdmin($this, $preset);
    schoolSetting('a', 'site.qna.enabled', true);
    qnaRow(['sort_order' => 4]);

    $response = $this->post(QNA_ADMIN, [
        'topic' => threeTexts('Biaya', 'Costs'),
        'question' => threeTexts(' Berapa biaya formulir? '),
        'answer' => threeTexts("Gratis.\nTidak ada biaya."),
        'is_published' => true,
    ])->assertRedirect('/admin/situs/tanya-jawab');

    expect(StaffAccounts::flash($response))->toBe(['success' => Copy::get('SitusAdmin.qna.saved')]);

    $item = inSchoolA(static fn (): SiteQnaItem => SiteQnaItem::query()->where('topic', 'Biaya')->sole());

    expect($item->question)->toBe('Berapa biaya formulir?')
        ->and($item->topic_en)->toBe('Costs')
        ->and($item->question_en)->toBeNull()
        ->and($item->sort_order)->toBeGreaterThan(4)
        ->and($item->is_published)->toBeTrue()
        ->and(situsAudit($item))->toBe(['created']);

    $this->get('http://a.test/tanya-jawab')->assertOk()->assertSee('Berapa biaya formulir?');
})->with(['umum', 'demo']);

it('keeps the spelling and the translations of a topic that exists already', function (): void {
    situsAdmin($this);
    qnaRow(['topic' => 'Jadwal', 'topic_en' => 'Schedule']);

    expect(StaffAccounts::flash($this->post(QNA_ADMIN, [
        'topic' => threeTexts('jadwal'),
        'question' => threeTexts('Kapan pengumuman?'),
        'answer' => threeTexts('Lihat halaman Jadwal.'),
        'is_published' => false,
    ])))->toHaveKey('success');

    $item = inSchoolA(static fn (): SiteQnaItem => SiteQnaItem::query()->where('question', 'Kapan pengumuman?')->sole());

    expect([$item->topic, $item->topic_en, $item->is_published])->toBe(['Jadwal', 'Schedule', false]);
});

it('changes, hides, shows and deletes a question', function (): void {
    situsAdmin($this);
    $item = qnaRow();

    expect(StaffAccounts::flash($this->put(QNA_ADMIN.'/'.$item->id, [
        'topic' => threeTexts($item->topic),
        'question' => threeTexts('Baru?', 'New?', 'جديد؟'),
        'answer' => threeTexts('Jawaban baru.'),
        'is_published' => true,
    ])))->toHaveKey('success');
    expect(StaffAccounts::flash($this->put(QNA_ADMIN.'/'.$item->id.'/tampil', ['active' => false])))->toHaveKey('success');

    $fresh = inSchoolA(static fn (): ?SiteQnaItem => $item->fresh());
    expect([$fresh->question, $fresh->question_ar, $fresh->answer_en, $fresh->is_published])
        ->toBe(['Baru?', 'جديد؟', null, false]);

    expect(StaffAccounts::flash($this->put(QNA_ADMIN.'/'.$item->id.'/tampil', ['active' => true])))->toHaveKey('success');
    $this->delete(QNA_ADMIN.'/'.$item->id)->assertRedirect('/admin/situs/tanya-jawab');

    expect(inSchoolA(static fn (): bool => SiteQnaItem::query()->whereKey($item->id)->exists()))->toBeFalse()
        ->and(inSchoolA(static fn (): bool => SiteQnaItem::withTrashed()->whereKey($item->id)->exists()))->toBeTrue()
        ->and(situsAudit($item))->toBe(['created', 'updated', 'updated', 'updated', 'deleted']);

    $this->put(QNA_ADMIN.'/'.$item->id.'/tampil', ['active' => true])->assertNotFound();
});

it('asks for the Indonesian topic, question and answer', function (): void {
    situsAdmin($this);

    $this->postJson(QNA_ADMIN, [
        'topic' => threeTexts('', 'Costs'),
        'question' => threeTexts(''),
        'answer' => threeTexts(str_repeat('a', 3001)),
        'is_published' => true,
    ])->assertJsonValidationErrors(['topic.id', 'question.id', 'answer.id']);

    expect(inSchoolA(static fn (): int => SiteQnaItem::query()->count()))->toBe(0);
});

it('saves a new order and refuses an old list', function (): void {
    situsAdmin($this);
    $first = qnaRow(['sort_order' => 1]);
    $second = qnaRow(['sort_order' => 2, 'topic' => 'Biaya']);

    expect(StaffAccounts::flash($this->put(QNA_ADMIN.'/urutan', ['ids' => [$second->id, $first->id]])))->toHaveKey('success');
    expect(inSchoolA(static fn (): array => SiteQnaItem::query()->orderBy('sort_order')->pluck('id')->all()))
        ->toBe([$second->id, $first->id]);

    expect(StaffAccounts::flash($this->put(QNA_ADMIN.'/urutan', ['ids' => [$first->id, 999_999]])))->toHaveKey('error');
});

it('renames a topic for all its questions, and joins it with a topic of that name', function (): void {
    situsAdmin($this);
    qnaRow(['topic' => 'Biaya']);
    qnaRow(['topic' => 'Biaya']);
    qnaRow(['topic' => 'Uang sekolah', 'topic_en' => 'Fees']);

    expect(StaffAccounts::flash($this->put(QNA_ADMIN.'/topik', ['current' => 'Biaya', 'topic' => threeTexts('uang sekolah', 'School fees')])))->toHaveKey('success');

    $topics = inSchoolA(static fn (): array => SiteQnaItem::query()->get(['topic', 'topic_en'])
        ->map(static fn (SiteQnaItem $item): array => [$item->topic, $item->topic_en])->unique()->values()->all());
    expect($topics)->toBe([['uang sekolah', 'School fees']]);

    expect(StaffAccounts::flash($this->put(QNA_ADMIN.'/topik', ['current' => 'Biaya', 'topic' => threeTexts('Lain')])))->toBe(['error' => Copy::get('SitusAdmin.qna.topicGone')]);
});

it('switches the public page off and on', function (): void {
    situsAdmin($this);
    qnaRow();

    foreach ([false, true] as $enabled) {
        expect(StaffAccounts::flash($this->put(QNA_ADMIN.'/pengaturan', ['enabled' => $enabled])))->toHaveKey('success');
        expect(inSchoolA(static fn (): mixed => resolve(SchoolSettings::class)->get('site.qna.enabled')))->toBe($enabled);
        $this->get('http://a.test/tanya-jawab')->assertStatus($enabled ? 200 : 404);
    }
});
