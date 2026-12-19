<?php

declare(strict_types=1);

namespace App\Modules\Situs\Support\Seo;

use App\Central\Models\Domain;
use App\Central\Models\School;
use Illuminate\Http\Request;

/**
 * Where the pages of the current school live for search engines (D-149, D-235): the base URL on the school's primary
 * domain (canonical links, sitemap, share image) and whether this request may be indexed. Only the production
 * environment on the primary domain is indexable; staging, test and secondary hosts (old domains, aliases) answer
 * `noindex` so they never compete with the real site. Built per call from the request (Octane).
 */
final readonly class SeoHost
{
    public function __construct(private Request $request) {}

    public static function for(Request $request): self
    {
        return new self($request);
    }

    /** The primary host of the current school, or null without a school or without a primary domain. */
    public function primaryHost(): ?string
    {
        $school = School::current();

        if (! $school instanceof School) {
            return null;
        }

        $host = $school->domains()->where('is_primary', true)->value('host');

        return is_string($host) && $host !== '' ? Domain::normalizeHost($host) : null;
    }

    public function isPrimaryHost(): bool
    {
        return $this->primaryHost() === Domain::normalizeHost($this->request->getHost());
    }

    /**
     * Search engines are invited in only in production, and on a school host only on its primary domain (aliases
     * and the default subdomain point to it instead). The central host has no school and no aliases.
     */
    public function indexable(): bool
    {
        if (! app()->environment('production')) {
            return false;
        }

        return ! School::current() instanceof School || $this->isPrimaryHost();
    }

    /**
     * Scheme and host of the canonical site without a trailing slash: this host (with its port) when it is the
     * primary domain or the school has none, else the primary domain with this request's scheme.
     */
    public function base(): string
    {
        $primary = $this->primaryHost();

        if ($primary === null || $primary === Domain::normalizeHost($this->request->getHost())) {
            return $this->request->getSchemeAndHttpHost();
        }

        return $this->request->getScheme().'://'.$primary;
    }

    /** An absolute URL on the canonical site from a root-relative path (`/en/jadwal`), without query. */
    public function url(string $path): string
    {
        $path = '/'.ltrim((string) parse_url($path, PHP_URL_PATH), '/');

        return $this->base().($path === '/' ? '/' : rtrim($path, '/'));
    }
}
