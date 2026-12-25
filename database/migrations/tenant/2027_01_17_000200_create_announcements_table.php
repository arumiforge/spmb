<?php

declare(strict_types=1);

use App\Modules\Pengumuman\Enums\AnnouncementKind;
use App\Modules\Pengumuman\Enums\PublicationStatus;
use App\Support\Database\EnumCheck;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Tenant: announcements of the school (D-156, data dictionary C.7). Everyone can read one that is approved or
 * published once `publish_at` has passed; that is checked when it is read, the hourly job only marks it. A slug stays
 * taken after its announcement is deleted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('wave_id')->nullable()->constrained('registration_waves')->nullOnDelete();
            $table->text('kind')->default(AnnouncementKind::General->value);
            $table->string('slug', 120)->unique();
            $table->jsonb('title');
            $table->jsonb('body');
            $table->text('status')->default(PublicationStatus::Draft->value);
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('approved_at')->nullable();
            $table->timestampTz('publish_at')->nullable();
            $table->timestampTz('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->index(['academic_year_id', 'kind']);
            $table->index(['status', 'publish_at']);
        });

        EnumCheck::add('announcements', 'kind', AnnouncementKind::class);
        EnumCheck::add('announcements', 'status', PublicationStatus::class);
        DB::statement(<<<'SQL'
            ALTER TABLE announcements ADD CONSTRAINT announcements_approval_check CHECK (
                (status = 'draft' AND approved_at IS NULL)
                OR (status <> 'draft' AND approved_at IS NOT NULL AND publish_at IS NOT NULL)
            )
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('announcements');
    }
};
