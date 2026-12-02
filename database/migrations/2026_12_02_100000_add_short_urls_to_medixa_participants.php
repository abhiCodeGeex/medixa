<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Short links for a participant's ID, made by the same TinyURL service as ScanLink:
 * one for the QR code (card) and one for the NFC wristband (scan link + ?t=nfc).
 * Cleared whenever the scan link is replaced, so a lost card's short link stops working.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medixa_participants', function (Blueprint $table): void {
            $table->string('qr_short_url', 255)->nullable()->after('scan_token');
            $table->string('nfc_short_url', 255)->nullable()->after('qr_short_url');
        });
    }

    public function down(): void
    {
        Schema::table('medixa_participants', function (Blueprint $table): void {
            $table->dropColumn(['qr_short_url', 'nfc_short_url']);
        });
    }
};
