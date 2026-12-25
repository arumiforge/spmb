<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Models\User;
use App\Modules\Pengumuman\Models\ResultOutcome;
use App\Modules\Pengumuman\Results\ResultOutcomes;
use App\Modules\Tes\Providers\TesServiceProvider;
use App\Platform\Audit\AuditEvent;
use App\Platform\Modules\ModuleManager;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Testing\TestResponse;
use Tests\Support\Results;
use Tests\Support\StaffAccounts;

/*
 * "Pengaturan → Hasil Seleksi" (`/pengaturan/hasil-seleksi`, R17; D-156, D-274): the results a school can give and the
 * note under a result.
 */

beforeEach(function (): void {
    school('a');
    Results::outcomes();
    $this->admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    $this->outcomes = resolve(ResultOutcomes::class);
});

/**
 * @param  array<string, mixed>  $data
 */
function hpCall(User $staff, string $method = 'GET', string $path = '', array $data = []): TestResponse
{
    School::forgetCurrent();
    $response = test()->actingAs($staff, 'web')->from('http://a.test/pengaturan/hasil-seleksi')->call($method, 'http://a.test/pengaturan/hasil-seleksi'.$path, $data);
    school('a');
    app()->instance('session.store', $response->baseRequest->session());

    return $response;
}

it('adds an outcome in the languages of the school, with a code from its label', function (): void {
    resolve(SchoolSettings::class)->set('school.languages', ['id', 'en']);
    $made = $this->outcomes->create(['label' => ['id' => 'Diterima bersyarat', 'en' => 'Conditional', 'ar' => 'x'], 'is_placed' => '1']);

    expect($made->refresh())->code->toBe('diterima_bersyarat')->label->toBe(['id' => 'Diterima bersyarat', 'en' => 'Conditional'])
        ->is_placed->toBeTrue()->sort_order->toBe(40)->is_active->toBeTrue()
        ->and($this->outcomes->create(['label' => ['id' => 'Cadangan!']])->code)->toBe('cadangan_2')
        ->and($this->outcomes->create(['label' => ['id' => 'Belum']])->code)->toBe('belum_2')
        ->and(Results::events($made))->toBe([AuditEvent::Created]);
});

it('refuses a bad label or code', function (array $input, string $field): void {
    expect(Results::errors(fn (): ResultOutcome => $this->outcomes->create($input)))->toHaveKey($field)
        ->and(ResultOutcome::query()->count())->toBe(3);
})->with([
    'no label' => [['label' => ['id' => ' ']], 'label.id'],
    'label is not a list' => [['label' => 'Diterima'], 'label.id'],
    'label too long' => [['label' => ['id' => str_repeat('a', 101)]], 'label.id'],
    'capital in code' => [['label' => ['id' => 'A'], 'code' => 'Lulus'], 'code'],
    'code too long' => [['label' => ['id' => 'A'], 'code' => str_repeat('a', 31)], 'code'],
    'code taken' => [['label' => ['id' => 'A'], 'code' => 'diterima'], 'code'],
    'filter word' => [['label' => ['id' => 'A'], 'code' => 'belum'], 'code'],
]);

it('keeps the text of a language the school does not use now', function (): void {
    $outcome = Results::outcome('cadangan');
    $outcome->forceFill(['label' => ['id' => 'Cadangan', 'ar' => 'احتياط']])->save();
    resolve(SchoolSettings::class)->set('school.languages', ['id']);
    $this->outcomes->update($outcome, ['label' => ['id' => 'Daftar tunggu']]);

    expect($outcome->refresh()->label)->toBe(['id' => 'Daftar tunggu', 'ar' => 'احتياط']);
});

it('fixes code and place while a result uses the outcome; the label stays free', function (): void {
    [$person] = Results::applicants(1);
    Results::published($person);
    $outcome = Results::of($person)->outcome;
    $label = ['id' => 'Lulus'];

    expect(Results::errors(fn () => $this->outcomes->update($outcome, ['label' => $label, 'code' => 'lulus'])))->toHaveKey('code')
        ->and(Results::errors(fn () => $this->outcomes->update($outcome, ['label' => $label, 'is_placed' => ! $outcome->is_placed])))->toHaveKey('is_placed')
        ->and(Results::errors(fn () => $this->outcomes->delete($outcome)))->toHaveKey('row')
        ->and($this->outcomes->update($outcome, ['label' => $label, 'code' => $outcome->code, 'is_placed' => $outcome->is_placed])->label)->toBe($label);
});

it('keeps an active outcome that gives a place', function (): void {
    $last = Results::outcome('diterima');
    $refused = [
        'is_placed' => fn () => $this->outcomes->update($last, ['label' => ['id' => 'Diterima'], 'is_placed' => false]),
        'row' => fn () => $this->outcomes->setActive($last, false),
    ];

    foreach ($refused as $field => $change) {
        expect(Results::errors($change))->toBe([$field => 'Harus ada minimal satu pilihan aktif yang menerima pendaftar di kelas.']);
    }

    expect(Results::errors(fn () => $this->outcomes->delete($last)))->toHaveKey('row')
        ->and($last->refresh())->is_placed->toBeTrue()->is_active->toBeTrue();

    $this->outcomes->create(['label' => ['id' => 'Diterima asrama'], 'is_placed' => true]);
    $this->outcomes->setActive($last, false);
    $this->outcomes->delete(Results::outcome('cadangan'));
    expect(ResultOutcome::query()->ordered()->pluck('code')->all())->toBe(['diterima', 'tidak_diterima', 'diterima_asrama'])
        ->and($last->refresh()->is_active)->toBeFalse();
});

it('reorders only with the complete list', function (): void {
    $ids = ResultOutcome::query()->ordered()->pluck('id')->all();
    $this->outcomes->reorder(array_reverse($ids));

    expect(ResultOutcome::query()->ordered()->pluck('id')->all())->toBe(array_reverse($ids))
        ->and(Results::errors(fn () => $this->outcomes->reorder([$ids[0]])))->toHaveKey('ids')
        ->and(Results::errors(fn () => $this->outcomes->reorder([$ids[0], $ids[1], $ids[1]])))->toHaveKey('ids');
});

it('shows and changes the list through the page', function (): void {
    [$person] = Results::applicants(1);
    Results::published($person);
    resolve(ModuleManager::class)->disable(TesServiceProvider::KEY);
    $page = hpCall($this->admin)->assertOk();

    expect(array_column($page->inertiaProps('outcomes'), 'code'))->toBe(ResultOutcome::query()->ordered()->pluck('code')->all())
        ->and(array_sum(array_column($page->inertiaProps('outcomes'), 'used')))->toBe(1)
        ->and($page->inertiaProps('scores'))->toBeNull();

    $response = hpCall($this->admin, 'POST', '/tambah', ['label' => ['id' => 'Mengundurkan diri']])->assertRedirect();
    expect(StaffAccounts::flash($response))->toBe(['success' => 'Pilihan hasil "Mengundurkan diri" ditambahkan.']);

    $new = Results::outcome('mengundurkan_diri');
    hpCall($this->admin, 'PUT', '/'.$new->id, ['label' => ['id' => '']])->assertSessionHasErrors('label.id');
    hpCall($this->admin, 'PUT', '/'.$new->id, ['label' => ['id' => 'Mundur']]);
    hpCall($this->admin, 'POST', '/'.$new->id.'/aktif', ['active' => false]);
    expect($new->refresh())->label->toBe(['id' => 'Mundur'])->is_active->toBeFalse();

    hpCall($this->admin, 'POST', '/urutkan', ['ids' => ResultOutcome::query()->orderByDesc('id')->pluck('id')->all()]);
    expect(ResultOutcome::query()->ordered()->first()?->id)->toBe($new->id);

    hpCall($this->admin, 'DELETE', '/'.$new->id);
    expect(ResultOutcome::query()->whereKey($new->id)->exists())->toBeFalse()
        ->and(StaffAccounts::flash(hpCall($this->admin, 'POST', '/urutkan', ['ids' => [1]])))->toHaveKey('error');
});

it('saves the note under a result and tells whether parents see scores', function (): void {
    hpCall($this->admin, 'POST', '/catatan', ['note' => ['id' => 'Daftar ulang mulai Senin.']]);
    expect(resolve(SchoolSettings::class)->get('results.note'))->toMatchArray(['id' => 'Daftar ulang mulai Senin.']);

    resolve(ModuleManager::class)->enable(TesServiceProvider::KEY);
    expect(hpCall($this->admin)->inertiaProps('scores.shown'))->toBeFalse();
    Results::showScores();
    $page = hpCall($this->admin);
    expect($page->inertiaProps('scores.shown'))->toBeTrue()
        ->and($page->inertiaProps('scores.url'))->toBe('/pengaturan/alur')
        ->and($page->inertiaProps('note.id'))->toBe('Daftar ulang mulai Senin.');
});
