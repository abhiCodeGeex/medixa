<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per time a short link is opened, plus a running total on the link itself so the
 * list can show and sort by hits without counting rows.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('short_url_hits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('short_url_id')->constrained()->cascadeOnDelete();
            // Copied from the link so a client's hits can be listed without a join.
            $table->unsignedBigInteger('client_id')->index();
            $table->timestamp('hit_at')->useCurrent();
            $table->string('device', 20)->nullable();
            $table->string('browser', 40)->nullable();
            $table->string('platform', 40)->nullable();
            $table->string('referrer_host')->nullable();
            $table->string('ip_address', 45)->nullable();

            $table->index(['short_url_id', 'hit_at']);
        });

        Schema::table('short_urls', function (Blueprint $table): void {
            $table->unsignedBigInteger('hits_count')->default(0)->after('is_active');
            $table->timestamp('last_hit_at')->nullable()->after('hits_count');
        });
    }

    public function down(): void
    {
        Schema::table('short_urls', function (Blueprint $table): void {
            $table->dropColumn(['hits_count', 'last_hit_at']);
        });

        Schema::dropIfExists('short_url_hits');
    }
};
