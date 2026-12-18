<?php

declare(strict_types=1);

namespace App\Central\Server\Http;

use App\Central\Server\ServerStatus;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Platform page "Kondisi server" (D-203, central host, guard `platform`): versions, services, queues, backups,
 * disk and migrations, read-only. Per school only the name and whether its database is up to date.
 */
final readonly class ServerStatusController
{
    public function __construct(private ServerStatus $status) {}

    public function __invoke(): Response
    {
        return Inertia::render('Platform/KondisiServer', [
            'title' => __('PlatformServer.title'),
            'description' => __('PlatformServer.description'),
            'versions' => $this->status->versions(),
            'services' => $this->status->services(),
            'queues' => $this->status->queues(),
            'backups' => $this->status->backups(),
            'disk' => $this->status->disk(),
            'migrations' => $this->status->migrations(),
            'checkedAt' => now()->toIso8601String(),
        ]);
    }
}
