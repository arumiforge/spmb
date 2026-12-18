<?php

declare(strict_types=1);

namespace App\Central\Domains\Cloudflare;

use App\Central\Models\Domain;

/**
 * Adds a hostname rule to a tunnel's raw ingress list (the `config.ingress` array of the tunnel configuration
 * API) without touching other rules: an existing rule for the host (without a path) gets the service, otherwise a
 * new rule goes right before the catch-all rule, which a tunnel needs last (added when the list has none).
 */
final class IngressEditor
{
    public const string CATCH_ALL = 'http_status:404';

    /**
     * @param  list<array<string, mixed>>  $rules
     * @return array{0: list<array<string, mixed>>, 1: 'created'|'updated'|'unchanged'}
     */
    public static function withRule(array $rules, string $host, string $service): array
    {
        $host = Domain::normalizeHost($host);

        foreach ($rules as $index => $rule) {
            if (self::hostOf($rule) === $host && ! isset($rule['path'])) {
                if (($rule['service'] ?? null) === $service) {
                    return [$rules, 'unchanged'];
                }

                $rules[$index]['service'] = $service;

                return [$rules, 'updated'];
            }
        }

        $catchAll = null;
        foreach ($rules as $index => $rule) {
            if (self::hostOf($rule) === null && ! isset($rule['path'])) {
                $catchAll = $index;
            }
        }

        $new = ['hostname' => $host, 'service' => $service];

        if ($catchAll === null) {
            return [[...$rules, $new, ['service' => self::CATCH_ALL]], 'created'];
        }

        array_splice($rules, $catchAll, 0, [$new]);

        return [array_values($rules), 'created'];
    }

    /**
     * @param  list<array<string, mixed>>  $rules
     * @return list<IngressRule>
     */
    public static function rules(array $rules): array
    {
        $result = [];

        foreach ($rules as $rule) {
            $service = $rule['service'] ?? null;
            if (is_string($service) && ! isset($rule['path'])) {
                $result[] = new IngressRule(self::hostOf($rule), $service);
            }
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $rule
     */
    private static function hostOf(array $rule): ?string
    {
        $hostname = $rule['hostname'] ?? null;

        return is_string($hostname) && $hostname !== '' ? Domain::normalizeHost($hostname) : null;
    }
}
