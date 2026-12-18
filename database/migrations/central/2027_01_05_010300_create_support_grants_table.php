<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Support\Database\EnumCheck;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Central: support access a school's Super Admin switched on (D-167, D-209). `granted_by_user_id` is the staff
 * account in the school's own database (no foreign key across databases), its name copied for the platform panel.
 * `role` is the school role whose permissions support gets. A grant is active while `ended_at` is null and now is
 * between `starts_at` and `until`; `ended_by` names who or what ended it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('support_grants', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('school_id')->constrained('schools')->cascadeOnDelete();
            $table->unsignedBigInteger('granted_by_user_id');
            $table->text('granted_by_name');
            $table->text('role')->default(SchoolRole::AdminSekolah->value);
            $table->timestampTz('starts_at');
            $table->timestampTz('until');
            $table->timestampTz('ended_at')->nullable();
            $table->text('ended_by')->nullable();
            $table->timestampsTz();

            $table->index(['school_id', 'ended_at', 'until']);
        });

        EnumCheck::add('support_grants', 'role', SchoolRole::class);
    }

    public function down(): void
    {
        Schema::dropIfExists('support_grants');
    }
};
