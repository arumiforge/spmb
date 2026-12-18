<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Import;

use App\Modules\Referensi\Enums\RegionLevel;
use Generator;
use Illuminate\Database\ConnectionInterface;

/**
 * Matches region names as a source writes them ("Prov. Jawa Tengah", "Kab. Banjarnegara", "Kec. Banjarmangu",
 * "Banjarkulon") to region codes (D-111), in memory, so an import of 177,000 schools needs no query per row.
 *
 * Each level is cleaned first: case, extra spaces and the usual words in front ("Prov.", "Kab.", "Kabupaten", "Kota",
 * "Kec.", "Desa", "Kel." …), plus the common short names of provinces. Matching runs from the province down, each
 * level only inside the regions still possible above it. Per level: the same name, then the same letters without
 * spaces and marks ("Getas Pejaten" = "Getaspejaten"), then, only inside a known parent, a name one or two letters off
 * ("Purwareja Klampok" → "Purworeja Klampok"; a tie means no answer). A level counts when exactly one region is
 * left; the result is the deepest level that counts, with all its parents (from its code). A level whose text matches
 * nothing stops the search there: the levels below are not guessed.
 *
 * Ported from the CI4 RegionMatcher; added for the bundled school list: "Adm."/"Administrasi" and "Kep." in regency
 * names ("Kota Adm. Jakarta Timur", "Kab. Adm. Kep. Seribu") and a district written with "Kota" in front
 * ("Kec. Kota Bogor Barat" → "Bogor Barat") when the full name fits nothing.
 */
final class RegionMatcher
{
    /** Common short names of provinces. */
    private const array PROVINCE_ALIASES = [
        'jateng' => 'jawa tengah', 'jatim' => 'jawa timur', 'jabar' => 'jawa barat', 'diy' => 'daerah istimewa yogyakarta',
        'yogyakarta' => 'daerah istimewa yogyakarta', 'jogja' => 'daerah istimewa yogyakarta', 'jogjakarta' => 'daerah istimewa yogyakarta',
        'di yogyakarta' => 'daerah istimewa yogyakarta', 'dki' => 'daerah khusus ibukota jakarta', 'dki jakarta' => 'daerah khusus ibukota jakarta',
        'jakarta' => 'daerah khusus ibukota jakarta', 'dk jakarta' => 'daerah khusus ibukota jakarta', 'daerah khusus jakarta' => 'daerah khusus ibukota jakarta',
        'ntb' => 'nusa tenggara barat', 'ntt' => 'nusa tenggara timur', 'sumut' => 'sumatera utara', 'sumbar' => 'sumatera barat',
        'sumsel' => 'sumatera selatan', 'kalbar' => 'kalimantan barat', 'kalteng' => 'kalimantan tengah', 'kalsel' => 'kalimantan selatan',
        'kaltim' => 'kalimantan timur', 'kaltara' => 'kalimantan utara', 'sulut' => 'sulawesi utara', 'sulteng' => 'sulawesi tengah',
        'sulsel' => 'sulawesi selatan', 'sultra' => 'sulawesi tenggara', 'sulbar' => 'sulawesi barat', 'babel' => 'kepulauan bangka belitung',
        'bangka belitung' => 'kepulauan bangka belitung', 'kepri' => 'kepulauan riau', 'nad' => 'aceh',
    ];

    /** Similar names are only tried when the candidates have at most this many parents. */
    private const int MAX_PARENTS_FOR_SIMILAR = 3;

    /** @var array<string, array{name: string, bare: string, kind: string|null, compact: string}> by code */
    private array $regions = [];

    /** @var array<string, list<string>> child codes by parent code ('' for provinces) */
    private array $children = [];

    /** @var array<int, array<string, list<string>>> codes by level and lower-case name, bare name and compact bare name */
    private array $byName = [];

    /** @var array<string, array{province: string|null, regency: string|null, district: string|null, village: string|null}> */
    private array $cache = [];

    /**
     * @param  iterable<array{0: string, 1: string}>  $regions  code, official name
     */
    public function __construct(iterable $regions)
    {
        foreach ($regions as [$code, $name]) {
            $code = (string) $code;
            $name = (string) $name;
            $level = RegionLevel::ofCode($code)->value;
            $lower = mb_strtolower($name);
            [$bare, $kind] = $this->bare($level, $lower);
            $compact = self::compact($bare);

            $this->regions[$code] = ['name' => $name, 'bare' => $bare, 'kind' => $kind, 'compact' => $compact];
            $this->children[self::parentOf($code) ?? ''][] = $code;

            foreach (array_unique([$lower, $bare, $compact]) as $key) {
                $this->byName[$level][$key][] = $code;
            }
        }
    }

    public static function fromConnection(ConnectionInterface $connection): self
    {
        $rows = $connection->table('regions')->orderBy('code')->cursor();

        return new self((static function () use ($rows): Generator {
            foreach ($rows as $row) {
                /** @var object{code: string, name: string} $row */
                yield [(string) $row->code, (string) $row->name];
            }
        })());
    }

    public function isEmpty(): bool
    {
        return $this->regions === [];
    }

    /**
     * @return array{province: string|null, regency: string|null, district: string|null, village: string|null} codes;
     *                                                                                                         null where no single region fits
     */
    public function match(?string $province, ?string $regency, ?string $district, ?string $village): array
    {
        $texts = [1 => trim((string) $province), 2 => trim((string) $regency), 3 => trim((string) $district), 4 => trim((string) $village)];
        $cacheKey = implode('|', array_map(mb_strtolower(...), $texts));

        return $this->cache[$cacheKey] ??= $this->resolve($texts);
    }

    /**
     * Cleaned text of one level: lower case, single spaces, no leading "Kab."/"Desa" words. For regencies the kind
     * ("kabupaten"/"kota") comes back separately. The third value is the cleaned text before the leading word was
     * removed (some official names start with such a word, e.g. the district "Kota Kudus").
     *
     * @return array{0: string, 1: string|null, 2: string} name, kind, name with the leading word
     */
    public static function normalise(int $level, string $text): array
    {
        $text = mb_strtolower(trim($text));
        $text = str_replace(['’', '`', '‘'], "'", $text);
        $text = (string) preg_replace('/[\s_]+/u', ' ', $text);
        $text = trim((string) preg_replace('/\s*[,(].*\z/u', '', $text));
        $raw = $text;
        $kind = null;

        $prefixes = match ($level) {
            1 => '(?:provinsi|propinsi|prov\.?|prop\.?)',
            2 => '(?:kabupaten|kab\.?|kotamadya|kodya|kota|kot\.?)',
            3 => '(?:kecamatan|kec\.?)',
            default => '(?:desa|ds\.?|kelurahan|kel\.?)',
        };

        if (preg_match('/\A'.$prefixes.'(?:\s+|(?<=\.))(.+)\z/u', $text, $m) === 1) {
            if ($level === 2) {
                $word = rtrim(strtok($text, ' .'), '.');
                $kind = in_array($word, ['kota', 'kotamadya', 'kodya', 'kot'], true) ? 'kota' : 'kabupaten';
            }

            $text = trim($m[1]);
        }

        if ($level === 2) {
            $text = self::regencyName($text);
        }

        if ($level === 1) {
            $text = self::PROVINCE_ALIASES[$text] ?? self::PROVINCE_ALIASES[str_replace('.', '', $text)] ?? $text;
        }

        return [$text, $kind, $raw];
    }

    /**
     * Letters and digits only: "getas pejaten" and "getaspejaten" compare equal.
     */
    public static function compact(string $text): string
    {
        return (string) preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtolower($text));
    }

    public static function parentOf(string $code): ?string
    {
        $dot = strrpos($code, '.');

        return $dot === false ? null : substr($code, 0, $dot);
    }

    /**
     * @param  array<int, string>  $texts
     * @return array{province: string|null, regency: string|null, district: string|null, village: string|null}
     */
    private function resolve(array $texts): array
    {
        /** @var list<string>|null $candidates null = not narrowed (no text above) */
        $candidates = null;
        $deepest = null;

        foreach ($texts as $level => $text) {
            if ($text === '') {
                // Nothing written: the level stays open, its children are searched under all candidates.
                $candidates = $candidates === null ? null : $this->childrenOf($candidates);

                continue;
            }

            $found = $this->find($level, $text, $candidates);

            if ($found === []) {
                break;
            }

            $candidates = $found;

            if (count($found) === 1) {
                $deepest = $found[0];
            }
        }

        $codes = ['province' => null, 'regency' => null, 'district' => null, 'village' => null];

        for ($code = $deepest; $code !== null; $code = self::parentOf($code)) {
            $codes[match (substr_count($code, '.')) {
                0 => 'province',
                1 => 'regency',
                2 => 'district',
                default => 'village',
            }] = $code;
        }

        return $codes;
    }

    /**
     * @param  list<string>|null  $parents
     * @return list<string>
     */
    private function find(int $level, string $text, ?array $parents): array
    {
        [$name, $kind, $raw] = self::normalise($level, $text);

        if ($name === '') {
            return [];
        }

        $found = $this->findAs($level, $name, $kind, $raw, $parents);

        // "Kota Kudus" written as the regency of Kabupaten Kudus: try again without the kind.
        if ($found === [] && $kind !== null) {
            $found = $this->findAs($level, $name, null, $raw, $parents);
        }

        // "Kec. Kota Bogor Barat" for the district "Bogor Barat".
        if ($found === [] && $level === 3 && str_starts_with($name, 'kota ')) {
            $found = $this->findAs($level, substr($name, 5), null, substr($name, 5), $parents);
        }

        return $found;
    }

    /**
     * @param  list<string>|null  $parents
     * @return list<string>
     */
    private function findAs(int $level, string $name, ?string $kind, string $raw, ?array $parents): array
    {
        $target = self::compact($name);
        $pool = $parents === null
            ? array_values(array_unique([
                ...$this->byName[$level][$name] ?? [],
                ...$this->byName[$level][$raw] ?? [],
                ...$this->byName[$level][$target] ?? [],
            ]))
            : $this->childrenOf($parents);

        $exact = [];
        $compact = [];

        foreach ($pool as $code) {
            $region = $this->regions[$code];

            if ($kind !== null && $region['kind'] !== null && $region['kind'] !== $kind) {
                continue;
            }

            if ($region['bare'] === $name || mb_strtolower($region['name']) === $raw) {
                $exact[] = $code;
            } elseif ($region['compact'] === $target) {
                $compact[] = $code;
            }
        }

        // A bare regency name that fits both "Kabupaten X" and "Kota X": the regency is the usual meaning.
        if ($level === 2 && $kind === null && count($exact) === 2) {
            $kabupaten = array_values(array_filter($exact, fn (string $code): bool => $this->regions[$code]['kind'] === 'kabupaten'));
            $exact = count($kabupaten) === 1 ? $kabupaten : $exact;
        }

        if ($exact !== [] || $compact !== []) {
            return $exact !== [] ? $exact : $compact;
        }

        return $parents === null ? [] : $this->similar($pool, $kind, $target);
    }

    /**
     * One or two letters off, inside a known parent only; a tie means no answer.
     *
     * @param  list<string>  $pool
     * @return list<string>
     */
    private function similar(array $pool, ?string $kind, string $target): array
    {
        $parents = array_unique(array_map(static fn (string $code): string => (string) self::parentOf($code), $pool));

        if (count($parents) > self::MAX_PARENTS_FOR_SIMILAR) {
            return [];
        }

        $best = [];
        $bestCost = PHP_INT_MAX;
        $allowed = mb_strlen($target) <= 5 ? 1 : 2;

        foreach ($pool as $code) {
            $region = $this->regions[$code];

            if (($kind !== null && $region['kind'] !== null && $region['kind'] !== $kind)
                || abs(strlen($region['compact']) - strlen($target)) > $allowed) {
                continue;
            }

            $cost = levenshtein($region['compact'], $target);

            if ($cost <= $allowed && $cost < $bestCost) {
                $best = [$code];
                $bestCost = $cost;
            } elseif ($cost === $bestCost) {
                $best[] = $code;
            }
        }

        return count($best) === 1 ? $best : [];
    }

    /**
     * @param  list<string>  $parents
     * @return list<string>
     */
    private function childrenOf(array $parents): array
    {
        $out = [];

        foreach (array_unique($parents) as $parent) {
            array_push($out, ...$this->children[$parent] ?? []);
        }

        return $out;
    }

    /**
     * The name without "Kabupaten"/"Kota" (regencies only) and that kind.
     *
     * @return array{0: string, 1: string|null}
     */
    private function bare(int $level, string $lower): array
    {
        if ($level === 2 && preg_match('/\A(kabupaten|kota)\s+(.+)\z/u', $lower, $m) === 1) {
            return [self::regencyName($m[2]), $m[1]];
        }

        return [$lower, null];
    }

    /**
     * A regency name without "Adm."/"Administrasi" in front and with "Kep." written out.
     */
    private static function regencyName(string $name): string
    {
        $name = (string) preg_replace('/\A(?:administrasi|adm\.?)(?:\s+|(?<=\.))/u', '', $name);

        return trim((string) preg_replace('/\bkep\.\s*/u', 'kepulauan ', $name));
    }
}
