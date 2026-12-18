<?php

declare(strict_types=1);

namespace App\Modules\Situs\Contracts;

/**
 * Visitor numbers for the footer counter of the public site (D-106, D-236). Situs binds NoVisitorCounts; Analitik
 * replaces it with its own counts while it is installed. The implementation decides whether the counter shows
 * (Analitik on and `analytics.footer_counter` on).
 */
interface VisitorCounts
{
    /**
     * @return array{today: int, month: int, total: int}|null null: no counter in the footer
     */
    public function footer(): ?array;
}
