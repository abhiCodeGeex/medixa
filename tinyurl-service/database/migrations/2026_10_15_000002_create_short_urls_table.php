<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('short_urls', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('code', 16)->unique();
            $table->text('long_url');
            // The caller's own reference, e.g. ScanLink's profile id.
            $table->string('external_id', 191)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['client_id', 'external_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('short_urls');
    }
};
