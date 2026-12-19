<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Tenant: the random tokens behind the card's QR code (D-247; data dictionary C.5). One active token per registration
 * (revoked_at null), reused on every print until staff renew it. The token is printed, so it is stored as issued:
 * it carries no personal data and opens only the minimal check page.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('card_tokens', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('registration_id')->index()->constrained('registrations')->cascadeOnDelete();
            $table->string('token', 64)->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('revoked_at')->nullable();
            $table->timestampTz('last_seen_at')->nullable();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('card_tokens');
    }
};
