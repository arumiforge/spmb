<?php

declare(strict_types=1);

use Symfony\Component\Finder\Finder;

/*
 * Every url() in resources/css must point at a file in the repository (D-229). Relative URLs are bundled by Vite
 * into public/build; root-relative URLs must name a committed file under public/. This catches CSS that refers to a
 * copy only a build step that no longer exists would write.
 */
it('points every CSS url() at a file that exists', function (): void {
    $missing = [];
    $checked = 0;

    foreach (Finder::create()->files()->in(resource_path('css'))->name('*.css') as $file) {
        preg_match_all('/url\(\s*["\']?([^"\')]+)["\']?\s*\)/', $file->getContents(), $matches);

        foreach ($matches[1] as $url) {
            if (preg_match('#^(data:|https?:|//|\#|var\()#', $url) === 1) {
                continue;
            }

            $path = strtok($url, '?#');
            $target = str_starts_with($path, '/')
                ? public_path(ltrim($path, '/'))
                : $file->getPath().'/'.$path;

            $checked++;

            if (! is_file($target)) {
                $missing[] = $file->getRelativePathname().': '.$url;
            }
        }
    }

    expect($checked)->toBeGreaterThan(0)
        ->and($missing)->toBe([]);
});
