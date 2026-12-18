<?php

declare(strict_types=1);

namespace Tests\Support\Audit;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * A queued job that creates an audited record: the audit row must carry the actor that dispatched the job.
 */
final class CreateAuditedApplicant implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $nama) {}

    public function handle(): void
    {
        AuditFixtures::tenantTable();

        AuditedApplicant::query()->create(['nama' => $this->nama]);
    }
}
