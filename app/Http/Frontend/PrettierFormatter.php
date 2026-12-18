<?php

declare(strict_types=1);

namespace App\Http\Frontend;

use Spatie\TypeScriptTransformer\Formatters\Formatter;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;

/**
 * Formats the generated TypeScript with the project's Prettier through pnpm (never npx or npm, D-175), so
 * `pnpm run lint:js` accepts resources/js/types/generated.d.ts as written.
 */
final class PrettierFormatter implements Formatter
{
    /**
     * @param  array<string>  $files
     */
    public function format(array $files): void
    {
        $process = new Process(['pnpm', 'exec', 'prettier', '--write', ...$files], base_path());
        $process->run();

        if (! $process->isSuccessful()) {
            throw new ProcessFailedException($process);
        }
    }
}
