<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Tenant: flows as data (D-228). `key` names the flow (`applicant`: the stages an applicant passes); `definition` holds
 * the ordered stages with their switch and options (shape in App\Modules\Pengaturan\Forms\StandardFlow). A school
 * without a row uses the standard flow.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flows', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 40)->unique();
            $table->jsonb('definition');
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flows');
    }
};
