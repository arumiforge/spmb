<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Platform\Settings\Contracts\SchoolSettings;
use App\Platform\Settings\Contracts\SettingScope;
use App\Platform\Settings\Contracts\SettingSource;
use App\Platform\Settings\DatabaseSchoolSettings;
use App\Platform\Settings\Events\SettingChanged;
use App\Platform\Settings\Exceptions\UnknownSetting;
use App\Tenancy\Exceptions\NoCurrentSchool;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;

function schoolSettings(): SchoolSettings
{
    app()->forgetScopedInstances();

    return resolve(SchoolSettings::class);
}

beforeEach(function (): void {
    Event::fake([SettingChanged::class]);
});

it('needs a current school', function (): void {
    School::forgetCurrent();

    schoolSettings()->get('school.identity.name');
})->throws(NoCurrentSchool::class, 'School settings need a current school.');

it('stores a school value in the school database and announces it with the school', function (): void {
    $school = school('a');

    schoolSettings()->set('school.identity.name', 'Sekolah Contoh');

    expect(schoolSettings()->get('school.identity.name'))->toBe('Sekolah Contoh')
        ->and(schoolSettings()->value('school.identity.name')->source)->toBe(SettingSource::Stored)
        ->and(DB::connection('tenant')->table('settings')->where('key', 'school.identity.name')->exists())->toBeTrue()
        ->and(DB::connection('central')->table('platform_settings')->count())->toBe(0);

    Event::assertDispatched(fn (SettingChanged $event): bool => $event->scope === SettingScope::School
        && $event->key === 'school.identity.name'
        && $event->old === null
        && $event->new === 'Sekolah Contoh'
        && $event->schoolId === $school->id);
});

it('answers with neutral defaults for a new school', function (): void {
    school('a');
    $settings = schoolSettings();

    expect($settings->get('school.timezone'))->toBe('Asia/Jakarta')
        ->and($settings->get('school.languages'))->toBe(['id'])
        ->and($settings->get('registration.online_open'))->toBeTrue()
        ->and($settings->get('school.identity.name'))->toBeNull()
        ->and($settings->value('registration.number.format')->source)->toBe(SettingSource::Default);
});

it('caches the rows per school and drops the cache on every write', function (): void {
    school('a');
    schoolSettings()->set('school.identity.short_name', 'Pendaftaran dibuka');

    expect(Cache::has(DatabaseSchoolSettings::CACHE_KEY))->toBeFalse();

    expect(schoolSettings()->get('school.identity.short_name'))->toBe('Pendaftaran dibuka')
        ->and(Cache::has(DatabaseSchoolSettings::CACHE_KEY))->toBeTrue();

    // A change behind the store's back is not seen while the cache lives.
    DB::connection('tenant')->table('settings')->where('key', 'school.identity.short_name')->update(['value' => json_encode('Diam-diam')]);
    expect(schoolSettings()->get('school.identity.short_name'))->toBe('Pendaftaran dibuka');

    schoolSettings()->set('school.identity.short_name', 'Pendaftaran ditutup');
    expect(Cache::has(DatabaseSchoolSettings::CACHE_KEY))->toBeFalse()
        ->and(schoolSettings()->get('school.identity.short_name'))->toBe('Pendaftaran ditutup');

    schoolSettings()->forget('school.identity.short_name');
    expect(Cache::has(DatabaseSchoolSettings::CACHE_KEY))->toBeFalse()
        ->and(schoolSettings()->get('school.identity.short_name'))->toBeNull();
});

it('sees its own writes on a held instance', function (): void {
    school('a');
    $settings = schoolSettings();

    expect($settings->get('messages.batch_size'))->toBe(20);
    $settings->set('messages.batch_size', 50);

    expect($settings->get('messages.batch_size'))->toBe(50);
});

it('keeps secrets encrypted in the database and in the cache', function (): void {
    school('a');
    schoolSettings()->set('messages.fonnte_token', 'token-fonnte-abcd-5678');
    schoolSettings()->get('messages.fonnte_token');

    $row = DB::connection('tenant')->table('settings')->where('key', 'messages.fonnte_token')->first();

    expect($row?->encrypted)->toBeTrue()
        ->and((string) $row?->value)->not->toContain('abcd')
        ->and(serialize(Cache::get(DatabaseSchoolSettings::CACHE_KEY)))->not->toContain('abcd')
        ->and(schoolSettings()->get('messages.fonnte_token'))->toBe('token-fonnte-abcd-5678')
        ->and(schoolSettings()->value('messages.fonnte_token')->masked)->toEndWith('5678');

    Event::assertDispatched(fn (SettingChanged $event): bool => is_string($event->new)
        && ! str_contains($event->new, 'abcd'));
});

it('stores translated text and lists', function (): void {
    school('a');
    schoolSettings()->set('tes.instructions', ['id' => 'Bawa pensil', 'en' => 'Bring a pencil']);
    schoolSettings()->set('school.languages', ['id', 'ar']);

    expect(schoolSettings()->get('tes.instructions'))->toMatchArray(['id' => 'Bawa pensil', 'en' => 'Bring a pencil'])
        ->and(schoolSettings()->get('school.languages'))->toBe(['id', 'ar']);
});

it('rejects invalid school values in plain Indonesian', function (): void {
    school('a');

    try {
        schoolSettings()->set('school.branding.brand_color', 'merah');
        $this->fail('Validation must fail.');
    } catch (ValidationException $exception) {
        expect($exception->errors()['school.branding.brand_color'][0])->toContain('kode warna');
    }
});

it('refuses platform keys', function (): void {
    school('a');

    schoolSettings()->get('platform.mail.host');
})->throws(UnknownSetting::class);
