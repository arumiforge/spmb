<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Modules\Pengaturan\Http\Support\Copy;
use App\Platform\Audit\Models\AuditLog;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\StaffAccounts;

require_once __DIR__.'/Support.php';

const POPUP_ADMIN = 'http://a.test/admin/situs/popup';

beforeEach(function (): void {
    School::forgetCurrent();
});

afterEach(function (): void {
    inSchoolA(static fn () => Storage::disk('school')->deleteDirectory('branding'));
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function popupInput(array $overrides = []): array
{
    return [
        'enabled' => true, 'title' => threeTexts('Libur kantor'), 'body' => threeTexts('Kantor tutup besok.'),
        'link_url' => '', 'button_label' => threeTexts(''), 'frequency' => 'once', 'starts_at' => '', 'ends_at' => '',
        ...$overrides,
    ];
}

function popupSetting(string $name): mixed
{
    return inSchoolA(static fn (): mixed => resolve(SchoolSettings::class)->get('site.popup.'.$name));
}

function popupPicture(string $name = 'poster.png'): UploadedFile
{
    return UploadedFile::fake()->image($name, 600, 400);
}

it('saves the popup, in the school time zone, and shows it on the home page', function (string $preset): void {
    situsAdmin($this, $preset);
    schoolSetting('a', 'school.timezone', 'Asia/Jakarta');
    $this->travelTo('2027-06-30 05:00:00');

    $response = $this->put(POPUP_ADMIN, popupInput([
        'title' => threeTexts('Libur kantor', 'Office closed'),
        'link_url' => '/jadwal',
        'button_label' => threeTexts('Lihat jadwal'),
        'frequency' => 'daily',
        'starts_at' => '2027-06-30T07:00',
        'ends_at' => '2027-07-02T16:00',
    ]))->assertRedirect('/admin/situs/popup');

    expect(StaffAccounts::flash($response))->toBe(['success' => Copy::get('SitusAdmin.popup.saved')])
        ->and(popupSetting('starts_at')->toIso8601ZuluString())->toBe('2027-06-30T00:00:00Z')
        ->and(popupSetting('frequency'))->toBe('daily')
        ->and(inSchoolA(static fn (): bool => AuditLog::query()->where('event', 'setting_changed')->exists()))->toBeTrue();

    $this->get(POPUP_ADMIN)->assertInertia(fn ($page) => $page
        ->where('values.title.en', 'Office closed')
        ->where('values.starts_at', '2027-06-30T07:00')
        ->where('values.ends_at', '2027-07-02T16:00')
        ->where('previewUrl', '/?popup=pratinjau'));

    $this->get('http://a.test/')->assertOk()->assertSee('Libur kantor');
})->with(['umum', 'demo']);

it('explains what is missing or wrong', function (array $input, string $field, string $message): void {
    situsAdmin($this)->putJson(POPUP_ADMIN, popupInput($input))->assertJsonValidationErrors([$field => Copy::get($message)]);

    expect(popupSetting('enabled'))->toBeFalse();
})->with([
    'nothing to show' => [['title' => threeTexts(''), 'body' => threeTexts('')], 'title.id', 'SitusAdmin.popup.empty'],
    'only a translation' => [['title' => threeTexts('', 'Closed')], 'title.id', 'SitusAdmin.popup.indonesianFirst'],
    'button without a link' => [['button_label' => threeTexts('Buka')], 'link_url', 'SitusAdmin.popup.linkMissing'],
    'unsafe link' => [['link_url' => 'javascript:alert(1)'], 'link_url', 'SitusAdmin.linkInvalid'],
    'other host without https' => [['link_url' => '//contoh.test'], 'link_url', 'SitusAdmin.linkInvalid'],
    'end before start' => [['starts_at' => '2027-07-02T08:00', 'ends_at' => '2027-07-02T08:00'], 'ends_at', 'SitusAdmin.popup.endBeforeStart'],
    'unreadable time' => [['starts_at' => 'besok'], 'starts_at', 'SitusAdmin.popup.timeInvalid'],
]);

it('refuses an unknown frequency and may be saved empty while it is off', function (): void {
    situsAdmin($this);

    $this->putJson(POPUP_ADMIN, popupInput(['frequency' => 'hourly']))->assertJsonValidationErrors('frequency');
    expect(StaffAccounts::flash($this->put(POPUP_ADMIN, popupInput(['enabled' => false, 'title' => threeTexts(''), 'body' => threeTexts('')]))))->toHaveKey('success');
});

it('stores, replaces and removes the picture', function (): void {
    situsAdmin($this);

    expect(StaffAccounts::flash($this->post(POPUP_ADMIN.'/gambar', ['file' => popupPicture()])))->toHaveKey('success');
    $first = popupSetting('image');
    expect($first)->toStartWith('branding/popup-');

    $url = $this->get(POPUP_ADMIN)->inertiaPage()['props']['image']['url'];
    $this->get('http://a.test'.parse_url((string) $url, PHP_URL_PATH))->assertOk();

    // A picture alone is enough to show the popup.
    expect(StaffAccounts::flash($this->put(POPUP_ADMIN, popupInput(['title' => threeTexts(''), 'body' => threeTexts('')]))))->toHaveKey('success');

    expect(StaffAccounts::flash($this->post(POPUP_ADMIN.'/gambar', ['file' => popupPicture('lain.png')])))->toHaveKey('success');
    $second = popupSetting('image');
    expect($second)->not->toBe($first)
        ->and(inSchoolA(static fn (): array => [Storage::disk('school')->exists($first), Storage::disk('school')->exists($second)]))
        ->toBe([false, true]);

    expect(StaffAccounts::flash($this->delete(POPUP_ADMIN.'/gambar')))->toHaveKey('success');
    expect(popupSetting('image'))->toBeNull()
        ->and(inSchoolA(static fn (): bool => Storage::disk('school')->exists($second)))->toBeFalse();
});

it('refuses a file that is not a picture', function (): void {
    situsAdmin($this)
        ->postJson(POPUP_ADMIN.'/gambar', ['file' => UploadedFile::fake()->create('surat.pdf', 10, 'application/pdf')])
        ->assertJsonValidationErrors(['file' => Copy::get('Pengaturan.image.type')]);

    expect(popupSetting('image'))->toBeNull();
});
