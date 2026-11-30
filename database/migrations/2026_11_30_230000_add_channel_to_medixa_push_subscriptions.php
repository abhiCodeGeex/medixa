<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Push subscriptions can be Web Push (browsers / PWA) or FCM device tokens (native phone and watch apps). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medixa_push_subscriptions', function (Blueprint $table) {
            $table->string('channel', 16)->default('webpush')->after('user_id'); // webpush | fcm
            $table->string('platform', 16)->nullable()->after('channel');        // android, ios, wearos, watchos, web
        });
    }

    public function down(): void
    {
        Schema::table('medixa_push_subscriptions', function (Blueprint $table) {
            $table->dropColumn(['channel', 'platform']);
        });
    }
};
