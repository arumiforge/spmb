<?php

declare(strict_types=1);

use App\Modules\Pendaftaran\Duplicates\DuplicateDetector;
use App\Modules\Pendaftaran\Duplicates\DuplicateMatch;
use App\Modules\Pendaftaran\Duplicates\DuplicateResult;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\RegistrationWave;
use Tests\Support\Applicants;

beforeEach(function (): void {
    school('a');
    $this->wave = RegistrationWave::factory()->for(AcademicYear::factory()->current(), 'academicYear')->create();
    $this->year = $this->wave->academicYear;
    $this->existing = Applicants::registration([
        'full_name' => 'Siti Nur’aini',
        'birth_date' => '2014-03-09',
        'nik' => '3300000000000101',
        'nisn' => '0140000101',
    ], wave: $this->wave);
});

/**
 * @param  array<string, mixed>  $applicant
 */
function findDuplicates(array $applicant, AcademicYear $year): DuplicateResult
{
    return resolve(DuplicateDetector::class)->find([
        'nik' => '3399999999999999',
        'nisn' => '0999999999',
        'full_name' => 'Anak Lain',
        'birth_date' => '2013-01-01',
        ...$applicant,
    ], $year);
}

it('matches the same NIK, written with spaces or dashes', function (): void {
    $result = findDuplicates(['nik' => '3300 0000-0000 0101'], $this->year);

    expect($result->isPossibleDuplicate())->toBeTrue()
        ->and($result->registrationIds)->toBe([$this->existing->id])
        ->and($result->matches)->toBe([DuplicateMatch::Nik]);
});

it('matches the same NISN', function (): void {
    $result = findDuplicates(['nisn' => '0140000101'], $this->year);

    expect($result->registrationIds)->toBe([$this->existing->id])
        ->and($result->matches)->toBe([DuplicateMatch::Nisn]);
});

it('matches the normalised name with the same birth date', function (): void {
    $result = findDuplicates(['full_name' => '  SITI  nur\'aini ', 'birth_date' => '2014-03-09'], $this->year);

    expect($result->registrationIds)->toBe([$this->existing->id])
        ->and($result->matches)->toBe([DuplicateMatch::NameAndBirthDate]);
});

it('does not match the same name with another birth date', function (): void {
    expect(findDuplicates(['full_name' => 'Siti Nur’aini', 'birth_date' => '2014-03-10'], $this->year)->isPossibleDuplicate())
        ->toBeFalse();
});

it('lists every way a registration matched', function (): void {
    $result = findDuplicates([
        'nik' => '3300000000000101',
        'nisn' => '0140000101',
        'full_name' => 'Siti Nuraini',
        'birth_date' => new DateTimeImmutable('2014-03-09'),
    ], $this->year);

    expect($result->matches)->toBe([DuplicateMatch::Nik, DuplicateMatch::Nisn, DuplicateMatch::NameAndBirthDate]);
});

it('finds nothing for a new child', function (): void {
    $result = findDuplicates([], $this->year);

    expect($result->isPossibleDuplicate())->toBeFalse()
        ->and($result->registrationIds)->toBe([])
        ->and($result->messageKey())->toBeNull()
        ->and($result->message())->toBeNull();
});

it('finds nothing without any value to compare', function (): void {
    expect(resolve(DuplicateDetector::class)->find(['nik' => '', 'nisn' => null, 'full_name' => 'Siti Nur’aini'], $this->year)
        ->isPossibleDuplicate())->toBeFalse();
});

it('only looks within the academic year', function (): void {
    $other = AcademicYear::factory()->create();

    expect(findDuplicates(['nik' => '3300000000000101'], $other)->isPossibleDuplicate())->toBeFalse();
});

it('ignores deleted registrations and students but counts cancelled ones', function (): void {
    $this->existing->update(['status' => RegistrationStatus::Cancelled]);

    expect(findDuplicates(['nik' => '3300000000000101'], $this->year)->isPossibleDuplicate())->toBeTrue();

    $this->existing->delete();

    expect(findDuplicates(['nik' => '3300000000000101'], $this->year)->isPossibleDuplicate())->toBeFalse();

    $second = Applicants::registration(['nik' => '3300000000000202'], wave: $this->wave);
    $second->student->delete();

    expect(findDuplicates(['nik' => '3300000000000202'], $this->year)->isPossibleDuplicate())->toBeFalse();
});

it('leaves out the registration being edited', function (): void {
    $result = resolve(DuplicateDetector::class)->find(['nik' => '3300000000000101'], $this->year, $this->existing->id);

    expect($result->isPossibleDuplicate())->toBeFalse();
});

it('gives a neutral hint that reveals nothing about the other record', function (string $locale): void {
    app()->setLocale($locale);
    $result = findDuplicates(['nik' => '3300000000000101'], $this->year);
    $message = (string) $result->message();

    expect($result->messageKey())->toBe(DuplicateResult::MESSAGE_KEY)
        ->and($message)->not->toBe('')
        ->and($message)->not->toBe(DuplicateResult::MESSAGE_KEY)
        ->and($message)->not->toContain($this->existing->registration_number)
        ->and($message)->not->toContain('Siti')
        ->and($message)->not->toContain('3300')
        ->and($message)->not->toContain('0140000101')
        ->and($message)->toBe((string) findDuplicates(['nisn' => '0140000101'], $this->year)->message());
})->with(['id', 'en', 'ar']);
