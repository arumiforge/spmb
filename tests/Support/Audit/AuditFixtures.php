<?php

declare(strict_types=1);

namespace Tests\Support\Audit;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Test-only tables for the audit tests. The tenant table is created in the current school's database when missing
 * (school databases are emptied, not dropped, between tests); the central table lives inside the per-test central
 * transaction (DDL is transactional in PostgreSQL) and disappears with it.
 */
final class AuditFixtures
{
    public static function tenantTable(): void
    {
        $schema = Schema::connection('tenant');

        if ($schema->hasTable('audit_test_applicants')) {
            return;
        }

        $schema->create('audit_test_applicants', function (Blueprint $table): void {
            $table->id();
            $table->text('nama');
            $table->text('nik')->nullable();
            $table->text('penghasilan')->nullable();
            $table->text('catatan')->nullable();
            $table->jsonb('pilihan')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();
        });
    }

    public static function centralTable(): void
    {
        Schema::connection('central')->create('audit_test_central_things', function (Blueprint $table): void {
            $table->id();
            $table->text('label');
            $table->timestampsTz();
        });
    }
}
