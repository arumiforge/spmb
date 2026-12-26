<?php

declare(strict_types=1);

use App\Modules\Asisten\Answers\QnaMatcher;
use App\Modules\Situs\Models\SiteQnaItem;
use App\Platform\Settings\Contracts\SchoolSettings;
use Database\Factories\SiteQnaItemFactory;

/** The search over published Tanya Jawab entries (D-110). */
beforeEach(function (): void {
    school('a');
    resolve(SchoolSettings::class)->set('site.qna.enabled', true);

    foreach ([
        ['Cara mendaftar', 'Bagaimana cara mendaftar?', 'Buka halaman [Daftar](/daftar) lalu isi formulir.'],
        ['Cara mendaftar', 'Bisakah saya mendaftar lewat HP?', 'Bisa, formulir bisa diisi dari HP.'],
        ['Biaya', 'Berapa biaya pendaftaran?', 'Pendaftaran tidak dipungut biaya.'],
        ['Biaya', 'Apakah ada keringanan biaya atau beasiswa?', 'Ada beasiswa untuk anak yatim.'],
        ['Gelombang', 'Kapan pendaftaran dibuka?', 'Lihat halaman jadwal.'],
        ['Tes', 'Kapan dan di mana tes dilaksanakan?', 'Di sekolah, sesuai kartu.'],
        ['Kartu dan status', 'Kartu pendaftaran hilang. Apa yang harus saya lakukan?', 'Unduh lagi lewat Cek Status.'],
    ] as [$topic, $question, $answer]) {
        SiteQnaItemFactory::new()->create(['topic' => $topic, 'question' => $question, 'answer' => $answer, 'topic_en' => null, 'question_en' => null, 'answer_en' => null]);
    }
});

function matched(string $question): ?string
{
    return resolve(QnaMatcher::class)->match($question)['item']->question ?? null;
}

it('finds the closest entry', function (string $typed, string $expected): void {
    expect(matched($typed))->toBe($expected);
})->with([
    ['berapa biayanya?', 'Berapa biaya pendaftaran?'],
    ['cara daftar gimana', 'Bagaimana cara mendaftar?'],
    ['When does registration open?', 'Kapan pendaftaran dibuka?'],
    ['jadwal tes kapan', 'Kapan dan di mana tes dilaksanakan?'],
    ['kartu saya hilang', 'Kartu pendaftaran hilang. Apa yang harus saya lakukan?'],
]);

it('offers other close entries', function (): void {
    $related = resolve(QnaMatcher::class)->match('biaya pendaftaran')['related'] ?? [];

    expect(array_map(static fn (SiteQnaItem $item): string => $item->question, $related))->toContain('Apakah ada keringanan biaya atau beasiswa?');
});

it('misses unrelated questions and words that only stand in an answer', function (string $typed): void {
    expect(matched($typed))->toBeNull();
})->with(['Apakah ada asrama untuk santri putri?', 'halo', 'biaya asrama', 'yatim']);

it('ignores hidden entries and a Tanya Jawab page that is off', function (): void {
    SiteQnaItem::query()->where('question', 'Kartu pendaftaran hilang. Apa yang harus saya lakukan?')->update(['is_published' => false]);
    expect(matched('kartu saya hilang'))->toBeNull();

    resolve(SchoolSettings::class)->set('site.qna.enabled', false);
    expect(matched('berapa biayanya?'))->toBeNull();
});
