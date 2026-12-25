<?php

declare(strict_types=1);

use Illuminate\Support\Arr;

// React fills {name}; a Laravel :name in a page text would be shown to staff as it is.
it('writes the placeholders of the staff page texts for React', function (): void {
    /** @var array<string, mixed> $texts */
    $texts = require dirname(__DIR__, 3).'/lang/id/Pengumuman.php';
    $pages = Arr::dot(Arr::only($texts, ['list', 'form', 'preview', 'detail', 'results', 'dialog']));

    expect($pages)->not->toBeEmpty()
        ->and(array_filter($pages, static fn (mixed $text): bool => is_string($text) && preg_match('/(?<!\w):[a-z]+/', $text) === 1))
        ->toBe([]);
});
