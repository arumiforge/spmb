<?php

declare(strict_types=1);

use App\Enums\DomainStatus;
use App\Support\Database\EnumCheck;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Central: result of the last status check of a domain (D-166, D-220). The checks themselves (DNS, HTTPS, school
 * found) are kept in the domain's check history.
 */
return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        Schema::connection('central')->table('domains', function (Blueprint $table): void {
            $table->string('status', 16)->default(DomainStatus::Pending->value);
            $table->timestampTz('checked_at')->nullable();
        });

        EnumCheck::add('domains', 'status', DomainStatus::class, 'central');
    }

    public function down(): void
    {
        Schema::connection('central')->table('domains', function (Blueprint $table): void {
            $table->dropColumn(['status', 'checked_at']);
        });
    }
};
