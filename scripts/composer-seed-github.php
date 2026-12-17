<?php

declare(strict_types=1);

/*
 * Seeds Composer's file cache for locked packages that ship only a GitHub zipball (no git source), by cloning the
 * repository and archiving the locked commit. Needed in Claude cloud sessions, whose network proxy refuses GitHub
 * archive downloads (api.github.com/…/zipball, codeload) but allows git clones. Composer then installs those packages
 * from its cache. Harmless elsewhere: packages already cached are skipped.
 *
 *   php scripts/composer-seed-github.php [composer.lock]
 */

$lockFile = $argv[1] ?? __DIR__.'/../composer.lock';
$lock = json_decode((string) file_get_contents($lockFile), true, flags: JSON_THROW_ON_ERROR);
$cacheDir = trim((string) shell_exec('composer config -g cache-files-dir 2>/dev/null')) ?: getenv('HOME').'/.cache/composer/files';

foreach ([...$lock['packages'] ?? [], ...$lock['packages-dev'] ?? []] as $package) {
    $url = $package['dist']['url'] ?? '';
    if (! empty($package['source']) || ! preg_match('#^https://api\.github\.com/repos/([^/]+)/([^/]+)/zipball/([0-9a-f]{40})$#', $url, $m)) {
        continue;
    }
    [, $owner, $repo, $ref] = $m;
    $target = sprintf('%s/%s/%s.zip', $cacheDir, $package['name'], sha1($url));
    if (is_file($target)) {
        continue;
    }
    $tmp = sys_get_temp_dir().'/spmb-seed-'.bin2hex(random_bytes(4));
    $git = static fn (string $args): string => sprintf('git -C %s %s', escapeshellarg($tmp), $args);
    $commands = [
        sprintf('git init -q %s', escapeshellarg($tmp)),
        $git(sprintf('fetch -q --depth 1 %s %s', escapeshellarg("https://github.com/{$owner}/{$repo}.git"), $ref)),
        sprintf('mkdir -p %s', escapeshellarg(dirname($target))),
        $git(sprintf('archive --format=zip --prefix=%s/ -o %s %s', escapeshellarg("{$repo}-{$ref}"), escapeshellarg($target), $ref)),
    ];
    foreach ($commands as $command) {
        passthru($command, $status);
        if ($status !== 0) {
            fwrite(STDERR, "composer-seed-github: failed for {$package['name']}: {$command}\n");
            exit(1);
        }
    }
    shell_exec('rm -rf '.escapeshellarg($tmp));
    echo "composer-seed-github: cached {$package['name']} {$package['version']}\n";
}
