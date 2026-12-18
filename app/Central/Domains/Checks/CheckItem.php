<?php

declare(strict_types=1);

namespace App\Central\Domains\Checks;

use App\Central\Domains\Copy;

/**
 * The domain checklist (D-166, D-220), in the order it runs. Labels and hints are in lang/id/PlatformDomain.php
 * (`items.<key>`, `hints.<key>.*`).
 */
enum CheckItem: string
{
    /** The name is registered and answers in public DNS. */
    case Resolves = 'resolves';
    /** The domain is a zone in the platform's Cloudflare account. */
    case Zone = 'zone';
    /** The host is a proxied CNAME to the tunnel. */
    case Dns = 'dns';
    /** The tunnel's ingress list forwards the host to the app. */
    case Ingress = 'ingress';
    /** `https://<host>/up` answers 2xx. */
    case Https = 'https';
    /** `https://<host>/.well-known/spmb-sekolah` proves the host is this school. */
    case School = 'school';

    /**
     * Items that must be ok for the domain to count as working; the Cloudflare items may be skipped.
     *
     * @return list<self>
     */
    public static function essential(): array
    {
        return [self::Resolves, self::Https, self::School];
    }

    public function label(): string
    {
        return Copy::get('items.'.$this->value);
    }
}
