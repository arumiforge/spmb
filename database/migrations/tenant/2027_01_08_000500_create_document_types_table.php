<?php

declare(strict_types=1);

use App\Modules\Pengaturan\Enums\DocumentDue;
use App\Modules\Pengaturan\Enums\DocumentKind;
use App\Support\Database\EnumCheck;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Tenant: documents a school asks for (D-118, D-224). `code` is unique among rows not deleted; at most one type
 * prints on the card (`show_on_card`, partial unique index). A paper document is never asked inside the form and
 * never printed on the card (checked by App\Modules\Pengaturan\Actions\SaveDocumentType). `template_path` is a path
 * on the school disk under `templates/`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_types', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 30);
            $table->text('name');
            $table->text('name_en')->nullable();
            $table->text('name_ar')->nullable();
            $table->text('description')->nullable();
            $table->text('description_en')->nullable();
            $table->text('description_ar')->nullable();
            $table->boolean('is_required')->default(true);
            $table->boolean('may_follow')->default(false);
            $table->integer('max_size_kb')->default(2048);
            $table->text('extensions')->default('jpg,jpeg,png,pdf');
            $table->text('template_path')->nullable();
            $table->text('template_name')->nullable();
            $table->boolean('template_enabled')->default(false);
            $table->text('template_label')->nullable();
            $table->text('template_label_en')->nullable();
            $table->text('template_label_ar')->nullable();
            $table->text('kind')->default(DocumentKind::Upload->value);
            $table->boolean('in_form')->default(false);
            $table->text('due_self')->default(DocumentDue::Registration->value);
            $table->text('due_assisted')->default(DocumentDue::Registration->value);
            $table->boolean('show_on_card')->default(false);
            $table->smallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
            $table->softDeletesTz();
        });

        EnumCheck::add('document_types', 'kind', DocumentKind::class);
        EnumCheck::add('document_types', 'due_self', DocumentDue::class);
        EnumCheck::add('document_types', 'due_assisted', DocumentDue::class);
        DB::statement('CREATE UNIQUE INDEX document_types_code_unique ON document_types (code) WHERE deleted_at IS NULL');
        DB::statement('CREATE UNIQUE INDEX document_types_show_on_card_unique ON document_types (show_on_card) WHERE show_on_card AND deleted_at IS NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('document_types');
    }
};
