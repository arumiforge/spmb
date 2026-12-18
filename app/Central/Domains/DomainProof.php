<?php

declare(strict_types=1);

namespace App\Central\Domains;

use App\Central\Models\School;
use Illuminate\Contracts\Config\Repository as Config;

/**
 * Proof that a host answers as a given school (D-220): an HMAC of the school's id with the app key. Served on every
 * school host at `/.well-known/spmb-sekolah` and compared by the domain checklist. It reveals nothing about the
 * school: without the app key it cannot be linked to an id, and each school's proof differs.
 */
final readonly class DomainProof
{
    public const string PATH = '/.well-known/spmb-sekolah';

    public function __construct(private Config $config) {}

    public function for(School $school): string
    {
        $key = $this->config->get('app.key');

        return hash_hmac('sha256', 'spmb-domain-proof:'.$school->id, is_string($key) ? $key : '');
    }

    public function matches(School $school, mixed $proof): bool
    {
        return is_string($proof) && hash_equals($this->for($school), $proof);
    }
}
