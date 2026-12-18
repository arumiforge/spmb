<?php

declare(strict_types=1);

use App\Support\Casts\Translations;

it('requires Indonesian and drops empty translations', function (): void {
    expect(Translations::normalise(['id' => 'Pendaftaran', 'en' => 'Registration', 'ar' => '']))
        ->toBe(['id' => 'Pendaftaran', 'en' => 'Registration'])
        ->and(fn (): array => Translations::normalise(['en' => 'Registration']))->toThrow(InvalidArgumentException::class);
});

it('falls back to Indonesian', function (): void {
    $text = ['id' => 'Pendaftaran', 'en' => 'Registration'];

    expect(Translations::in($text, 'en'))->toBe('Registration')
        ->and(Translations::in($text, 'ar'))->toBe('Pendaftaran')
        ->and(Translations::in(null, 'id'))->toBeNull();
});
