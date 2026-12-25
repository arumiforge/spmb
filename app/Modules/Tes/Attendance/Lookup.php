<?php

declare(strict_types=1);

namespace App\Modules\Tes\Attendance;

use App\Modules\Pendaftaran\Models\Registration;

/** What AttendeeLookup found: a refusal (friendly text), or the matching registrations with student and seat. */
final readonly class Lookup
{
    /**
     * @param  list<Registration>  $matches
     */
    public function __construct(public array $matches = [], public ?string $refusal = null, public bool $more = false) {}
}
