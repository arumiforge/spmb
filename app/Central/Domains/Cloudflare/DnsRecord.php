<?php

declare(strict_types=1);

namespace App\Central\Domains\Cloudflare;

/**
 * A DNS record of a zone as Cloudflare stores it (type A, AAAA, CNAME, …).
 */
final readonly class DnsRecord
{
    public function __construct(
        public string $id,
        public string $type,
        public string $name,
        public string $content,
        public bool $proxied,
    ) {}

    public function pointsTo(string $target): bool
    {
        return $this->type === 'CNAME' && rtrim(mb_strtolower($this->content), '.') === rtrim(mb_strtolower($target), '.');
    }
}
