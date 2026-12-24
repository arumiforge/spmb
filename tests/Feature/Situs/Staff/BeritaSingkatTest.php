<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Situs\Models\SiteNewsItem;
use App\Platform\Settings\Contracts\SchoolSettings;
use Tests\Support\StaffAccounts;

require_once __DIR__.'/Support.php';

const NEWS_ADMIN = 'http://a.test/admin/situs/berita-singkat';

beforeEach(function (): void {
    School::forgetCurrent();
});

/** @param  array<string, mixed>  $attributes */
function newsRow(array $attributes = []): SiteNewsItem
{
    return inSchoolA(static fn (): SiteNewsItem => SiteNewsItem::factory()->create([
        'starts_on' => null, 'ends_on' => null, 'is_active' => true, ...$attributes,
    ]));
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function newsInput(array $overrides = []): array
{
    return [
        'text' => threeTexts('Pendaftaran dibuka.'), 'url' => '', 'starts_on' => '', 'ends_on' => '', 'is_active' => true,
        ...$overrides,
    ];
}

it('lists the items with their state on the school clock', function (string $preset): void {
    situsAdmin($this, $preset);
    schoolSetting('a', 'school.timezone', 'Asia/Jakarta');
    // 17:30 UTC on 30 June is already 1 July in Jakarta.
    $this->travelTo('2027-06-30 17:30:00');

    newsRow(['sort_order' => 1, 'starts_on' => '2027-07-01', 'ends_on' => '2027-07-01']);
    newsRow(['sort_order' => 2, 'starts_on' => '2027-07-02']);
    newsRow(['sort_order' => 3, 'ends_on' => '2027-06-30']);
    newsRow(['sort_order' => 4, 'is_active' => false]);

    $this->get(NEWS_ADMIN)->assertOk()->assertInertia(fn ($page) => $page
        ->where('items.0.state', 'showing')
        ->where('items.1.state', 'scheduled')
        ->where('items.2.state', 'past')
        ->where('items.3.state', 'hidden')
        ->where('items.0.startsOn', '2027-07-01')
        ->has('settings.values.interval_seconds'));
})->with(['umum', 'demo']);

it('adds an item that shows on the website', function (string $preset): void {
    situsAdmin($this, $preset);
    schoolSetting('a', 'site.ticker.enabled', true);

    $response = $this->post(NEWS_ADMIN, newsInput(['text' => threeTexts('Kabar baru sekolah.', 'School news.'), 'url' => '/jadwal']))
        ->assertRedirect('/admin/situs/berita-singkat');

    expect(StaffAccounts::flash($response))->toBe(['success' => Copy::get('SitusAdmin.news.saved')]);

    $item = inSchoolA(static fn (): SiteNewsItem => SiteNewsItem::query()->sole());
    expect([$item->text, $item->text_en, $item->url, $item->starts_on])->toBe(['Kabar baru sekolah.', 'School news.', '/jadwal', null])
        ->and(situsAudit($item))->toBe(['created']);

    $this->get('http://a.test/')->assertOk()->assertSee('Kabar baru sekolah.');
})->with(['umum', 'demo']);

it('accepts a web address or a page of the website as link', function (string $url): void {
    expect(StaffAccounts::flash(situsAdmin($this)->post(NEWS_ADMIN, newsInput(['url' => $url]))))->toHaveKey('success');
})->with(['https://contoh.test/kabar', '/tanya-jawab']);

it('refuses another kind of link', function (string $url): void {
    situsAdmin($this)->postJson(NEWS_ADMIN, newsInput(['url' => $url]))
        ->assertJsonValidationErrors(['url' => Copy::get('SitusAdmin.linkInvalid')]);

    expect(inSchoolA(static fn (): int => SiteNewsItem::query()->count()))->toBe(0);
})->with(['javascript:alert(1)', '//contoh.test', 'jadwal', 'mailto:a@contoh.test']);

it('refuses an empty or long text and an end before the start', function (): void {
    situsAdmin($this);

    $this->postJson(NEWS_ADMIN, newsInput(['text' => threeTexts('', 'Only English')]))->assertJsonValidationErrors('text.id');
    $this->postJson(NEWS_ADMIN, newsInput(['text' => threeTexts(str_repeat('a', 161))]))->assertJsonValidationErrors('text.id');
    $this->postJson(NEWS_ADMIN, newsInput(['starts_on' => 'besok']))->assertJsonValidationErrors('starts_on');
    $this->postJson(NEWS_ADMIN, newsInput(['starts_on' => '2027-07-02', 'ends_on' => '2027-07-01']))
        ->assertJsonValidationErrors(['ends_on' => Copy::get('SitusAdmin.news.endBeforeStart')]);
    expect(StaffAccounts::flash($this->post(NEWS_ADMIN, newsInput(['starts_on' => '2027-07-01', 'ends_on' => '2027-07-01']))))->toHaveKey('success');
});

it('changes, hides and deletes an item', function (): void {
    situsAdmin($this);
    $item = newsRow();

    expect(StaffAccounts::flash($this->put(NEWS_ADMIN.'/'.$item->id, newsInput(['text' => threeTexts('Diubah.')]))))->toHaveKey('success');
    expect(StaffAccounts::flash($this->put(NEWS_ADMIN.'/'.$item->id.'/aktif', ['active' => false])))->toHaveKey('success');

    $fresh = inSchoolA(static fn (): ?SiteNewsItem => $item->fresh());
    expect([$fresh->text, $fresh->is_active])->toBe(['Diubah.', false]);

    $this->delete(NEWS_ADMIN.'/'.$item->id)->assertRedirect('/admin/situs/berita-singkat');
    expect(inSchoolA(static fn (): bool => SiteNewsItem::query()->whereKey($item->id)->exists()))->toBeFalse()
        ->and(situsAudit($item))->toBe(['created', 'updated', 'updated', 'deleted']);
});

it('saves a new order', function (): void {
    situsAdmin($this);
    $first = newsRow(['sort_order' => 1]);
    $second = newsRow(['sort_order' => 2]);

    expect(StaffAccounts::flash($this->put(NEWS_ADMIN.'/urutan', ['ids' => [$second->id, $first->id]])))->toHaveKey('success');
    expect(inSchoolA(static fn (): array => SiteNewsItem::query()->orderBy('sort_order')->pluck('id')->all()))
        ->toBe([$second->id, $first->id]);

    expect(StaffAccounts::flash($this->put(NEWS_ADMIN.'/urutan', ['ids' => [$first->id, 999_999]])))->toHaveKey('error');
});

it('saves the switch and the seconds per item', function (): void {
    expect(StaffAccounts::flash(situsAdmin($this)->put(NEWS_ADMIN.'/pengaturan', ['enabled' => true, 'interval_seconds' => 9])))->toHaveKey('success');

    expect(inSchoolA(static fn (): array => [
        resolve(SchoolSettings::class)->get('site.ticker.enabled'),
        resolve(SchoolSettings::class)->get('site.ticker.interval_seconds'),
    ]))->toBe([true, 9]);

    $this->putJson(NEWS_ADMIN.'/pengaturan', ['enabled' => true, 'interval_seconds' => 0])->assertJsonValidationErrors('interval_seconds');
});
