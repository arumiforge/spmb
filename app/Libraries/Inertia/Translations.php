<?php

declare(strict_types=1);

namespace App\Libraries\Inertia;

use App\Libraries\Locales;

/**
 * The `t` shared prop (plan 1.4): whole CI4 language files for the namespaces a page declares, so React,
 * PDFs and emails read the same source. Indonesian is the base; the current locale overrides it key by key.
 */
class Translations
{
    /**
     * @param list<string> $namespaces Language file names, e.g. ['App', 'Pendaftaran']
     *
     * @return array<string, array<string, mixed>>
     */
    public function load(array $namespaces, ?string $locale = null): array
    {
        $locale ??= Locales::current();
        $chain = array_values(array_unique([Locales::DEFAULT, $locale]));
        $out   = [];

        foreach (array_unique($namespaces) as $namespace) {
            if (preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $namespace) !== 1) {
                continue;
            }

            $lines = [];

            foreach ($chain as $code) {
                foreach (service('locator')->search("Language/{$code}/{$namespace}.php", 'php', false) as $file) {
                    $data = require $file;

                    if (is_array($data)) {
                        $lines = array_replace_recursive($lines, $data);
                    }
                }
            }

            $out[$namespace] = $lines;
        }

        return $out;
    }
}
