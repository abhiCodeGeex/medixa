<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Scan-page PIN (hashed 4-8 digit PIN + on/off) and the date the patient's photo should be
 * renewed. Additive only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medixa_patients', function (Blueprint $table): void {
            $table->string('scan_pin', 255)->nullable();
            $table->boolean('scan_pin_enabled')->default(false);
            $table->date('photo_expires_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('medixa_patients', function (Blueprint $table): void {
            $table->dropColumn(['scan_pin', 'scan_pin_enabled', 'photo_expires_at']);
        });
    }
};
