<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Tenant: the results a school can give an applicant (D-156, D-274), such as accepted or on the waiting list. A placed
 * outcome needs a class. Every school, new or existing, starts with three rows it can change on Hasil Seleksi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('result_outcomes', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 30)->unique();
            $table->jsonb('label');
            $table->boolean('is_placed')->default(false);
            $table->smallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
        });

        $outcomes = [
            ['diterima', ['id' => 'Diterima', 'en' => 'Accepted', 'ar' => 'مقبول'], true],
            ['cadangan', ['id' => 'Cadangan', 'en' => 'Waiting list', 'ar' => 'قائمة الانتظار'], false],
            ['tidak_diterima', ['id' => 'Belum diterima', 'en' => 'Not accepted this time', 'ar' => 'لم يُقبل هذه المرة'], false],
        ];

        foreach ($outcomes as $i => [$code, $label, $placed]) {
            DB::table('result_outcomes')->insert([
                'code' => $code,
                'label' => json_encode($label, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'is_placed' => $placed,
                'sort_order' => ($i + 1) * 10,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('result_outcomes');
    }
};
