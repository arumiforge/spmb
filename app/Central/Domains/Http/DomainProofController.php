<?php

declare(strict_types=1);

namespace App\Central\Domains\Http;

use App\Central\Domains\DomainProof;
use App\Central\Models\School;
use Illuminate\Http\JsonResponse;

/**
 * `GET /.well-known/spmb-sekolah` on a school host (D-220): the proof of the current school for the domain
 * checklist, and nothing else. On a central or unknown host the route answers the neutral 404 (`school`).
 */
final readonly class DomainProofController
{
    public function __construct(private DomainProof $proof) {}

    public function __invoke(): JsonResponse
    {
        $school = School::current();
        abort_unless($school instanceof School, 404);

        return response()
            ->json(['proof' => $this->proof->for($school)])
            ->header('Cache-Control', 'no-store');
    }
}
