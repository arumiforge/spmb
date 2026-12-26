<?php

declare(strict_types=1);

namespace App\Central\Ai;

/**
 * Rules for the base address of a `compatible` connection. The server itself sends the key and a question to this
 * address, so it must never point back into the server's own network (SSRF): the database, the queue, the container
 * host or a cloud metadata service would then receive the request and its answer could show up in an error text.
 * Only `https` on a public host is accepted: no localhost, single-label or internal names, and no private, link-local
 * or reserved IP ranges. PrismConnector checks the resolved addresses again just before it sends.
 */
final readonly class AiBaseUrl
{
    /** Names that never belong to a public service (RFC 6761, RFC 8375 and common internal suffixes). */
    private const array INTERNAL_SUFFIXES = [
        'localhost', 'local', 'localdomain', 'internal', 'intranet', 'lan', 'home', 'corp', 'private', 'test',
        'example', 'invalid', 'arpa', 'onion',
    ];

    private function __construct(public string $url, public string $host, public int $port) {}

    /** The address in one spelling (lower-case host, no trailing slash), or null when it is not allowed. */
    public static function parse(string $url): ?self
    {
        $url = trim($url);
        $parts = strlen($url) > 255 || preg_match('/[^\x21-\x7E]|\\\\/', $url) === 1 ? false : parse_url($url);

        // A user name in the address could hide the real host; a query or fragment cannot be part of a base address.
        if (! is_array($parts)
            || strtolower($parts['scheme'] ?? '') !== 'https'
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
            return null;
        }

        $host = rtrim(strtolower($parts['host'] ?? ''), '.');

        if (! self::allowedHost($host)) {
            return null;
        }

        $port = $parts['port'] ?? 443;

        return new self('https://'.$host.($port === 443 ? '' : ':'.$port).rtrim($parts['path'] ?? '', '/'), $host, $port);
    }

    /** Whether an IP address is on the public internet: not private, link-local, reserved, multicast, NAT64, 6to4 or Teredo. */
    public static function publicAddress(string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) !== false
            && preg_match('/^(22[4-9]|23\d)\.|^ff|^64:ff9b:|^2002:|^2001:0*:/i', $ip) !== 1;
    }

    private static function allowedHost(string $host): bool
    {
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return self::publicAddress($host);
        }

        // At least two labels, and a last one with a letter first: "0x7f.1" or "127.1" would be read as an IP address.
        if (strlen($host) > 253 || preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z][a-z0-9-]*[a-z0-9]$/', $host) !== 1) {
            return false;
        }

        return ! in_array(substr($host, (int) strrpos($host, '.') + 1), self::INTERNAL_SUFFIXES, true);
    }
}
