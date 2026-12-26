<?php

declare(strict_types=1);

use Tests\Support\StaffAccounts;

require_once __DIR__.'/Support.php';

/** The quick choices of Tanya Asisten: add, change, delete, sort and back to the built-in list (D-110, D-152). */
const PILIHAN_URL = 'http://a.test/admin/asisten/pilihan';

beforeEach(function (): void {
    school('a');
    $this->actingAs(asistenStaff(), 'web')->from('http://a.test/admin/asisten');
});

/**
 * @param  array<string, mixed>  $extra
 * @return array<string, mixed>
 */
function pilihan(string $label = 'Seragam', array $extra = []): array
{
    return ['kind' => 'answer', 'label' => ['id' => $label], 'answer' => ['id' => 'Seragam dibagikan saat **daftar ulang**.'], ...$extra];
}

it('copies the built-in list on the first change, so nothing disappears', function (): void {
    $before = asistenChoiceIds();
    $this->post(PILIHAN_URL, pilihan())->assertRedirect('http://a.test/admin/asisten')->assertSessionHasNoErrors();

    $choices = asistenChoices();
    $new = array_last($choices);

    expect(array_slice(array_column($choices, 'id'), 0, -1))->toBe($before)
        ->and($new['id'])->toMatch('/^[a-z0-9]{16}$/')
        ->and($new['label'])->toEqual(['id' => 'Seragam', 'en' => null, 'ar' => null])
        ->and($new['page'])->toBeNull()
        ->and(asistenAudits('asisten.quick_choices'))->toBe(1);
});

it('keeps only what belongs to the kind of choice', function (array $input, ?string $page, bool $answer): void {
    $this->post(PILIHAN_URL, $input)->assertSessionHasNoErrors();
    $new = array_last(asistenChoices());

    expect($new['kind'])->toBe($input['kind'])->and($new['page'])->toBe($page)->and($new['answer'] !== null)->toBe($answer);
})->with([
    'page' => [['kind' => 'page', 'page' => 'jadwal', 'label' => ['id' => 'Jadwal'], 'answer' => ['id' => 'x']], 'jadwal', false],
    'answer' => [['kind' => 'answer', 'page' => 'jadwal', 'label' => ['id' => 'Seragam'], 'answer' => ['id' => 'Ada.']], null, true],
    'whatsapp' => [['kind' => 'whatsapp', 'page' => '', 'label' => ['id' => 'Hubungi kami'], 'answer' => ['id' => '']], null, false],
]);

it('refuses incomplete or wrong input', function (array $input, string $field): void {
    $this->postJson(PILIHAN_URL, $input)->assertUnprocessable()->assertJsonValidationErrors([$field]);
    expect(asistenAudits('asisten.quick_choices'))->toBe(0);
})->with([
    'no text' => [fn (): array => pilihan(''), 'label.id'],
    'long text' => [fn (): array => pilihan(str_repeat('a', 61)), 'label.id'],
    'no answer' => [fn (): array => pilihan(extra: ['answer' => ['id' => '', 'en' => 'Yes']]), 'answer.id'],
    'long answer' => [fn (): array => pilihan(extra: ['answer' => ['id' => str_repeat('a', 1001)]]), 'answer.id'],
    'unknown kind' => [fn (): array => pilihan(extra: ['kind' => 'tautan']), 'kind'],
    'unknown page' => [fn (): array => pilihan(extra: ['kind' => 'page', 'page' => 'https://contoh.test']), 'page'],
    'no page' => [fn (): array => pilihan(extra: ['kind' => 'page']), 'page'],
]);

it('holds at most eight choices', function (): void {
    $this->post(PILIHAN_URL, pilihan('Satu'));
    $this->post(PILIHAN_URL, pilihan('Dua'));
    expect(StaffAccounts::flash($this->post(PILIHAN_URL, pilihan('Tiga'))->assertRedirect())['error'] ?? null)->toBeString();

    expect(asistenChoiceIds())->toHaveCount(8)->and(asistenAudits('asisten.quick_choices'))->toBe(2);
});

it('changes one choice and leaves the others', function (): void {
    $before = asistenChoices();
    $this->put(PILIHAN_URL.'/bawaan-biaya', pilihan('Biaya'))->assertSessionHasNoErrors();
    $after = asistenChoices();

    expect(array_column($after, 'id'))->toBe(array_column($before, 'id'))
        ->and($after[3]['label']['id'])->toBe('Biaya')
        ->and($after[0])->toEqual($before[0]);

    $this->put(PILIHAN_URL.'/tidak-ada', pilihan())->assertNotFound();
    $this->delete(PILIHAN_URL.'/tidak-ada')->assertNotFound();
});

it('deletes choices, but never the last one', function (): void {
    foreach (array_slice(asistenChoiceIds(), 1) as $id) {
        expect(StaffAccounts::flash($this->delete(PILIHAN_URL.'/'.$id))['success'] ?? null)->toBeString();
    }

    expect(StaffAccounts::flash($this->delete(PILIHAN_URL.'/'.asistenChoiceIds()[0]))['error'] ?? null)->toBeString();
    expect(asistenChoiceIds())->toHaveCount(1);
});

it('saves a new order with one audit entry', function (): void {
    $ids = array_reverse(asistenChoiceIds());
    expect(StaffAccounts::flash($this->put(PILIHAN_URL.'/urutan', ['ids' => $ids]))['success'] ?? null)->toBeString();
    expect(asistenChoiceIds())->toBe($ids)->and(asistenAudits('asisten.quick_choices'))->toBe(1);

    $this->put(PILIHAN_URL.'/urutan', ['ids' => $ids]);
    expect(asistenAudits('asisten.quick_choices'))->toBe(1);
});

it('refuses an order that is not exactly the list', function (Closure $change): void {
    $ids = asistenChoiceIds();
    $this->put(PILIHAN_URL.'/urutan', ['ids' => $change($ids)]);

    expect(asistenChoiceIds())->toBe($ids)->and(asistenAudits('asisten.quick_choices'))->toBe(0);
})->with([
    'one missing' => [fn (array $ids): array => array_slice(array_reverse($ids), 1)],
    'one unknown' => [fn (array $ids): array => ['asing', ...array_slice($ids, 1)]],
    'one extra' => [fn (array $ids): array => [...array_reverse($ids), 'asing']],
    'one twice' => [fn (array $ids): array => [$ids[1], ...array_slice($ids, 1)]],
    'nothing' => [fn (): array => []],
    'no list' => [fn (): string => 'bawaan-biaya'],
]);

it('goes back to the built-in list', function (): void {
    $before = asistenChoices();
    $this->put(PILIHAN_URL.'/bawaan-biaya', pilihan('Biaya'));
    expect(StaffAccounts::flash($this->delete(PILIHAN_URL))['success'] ?? null)->toBeString();

    expect(asistenChoices())->toEqual($before)->and(asistenAudits('asisten.quick_choices'))->toBe(2);
});
