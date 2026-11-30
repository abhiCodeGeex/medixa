<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Medixa Phase 1 completion:
 * - organisations (provider accounts) with members holding a level on all the organisation's participants;
 * - template-wide section settings (enabled + default permission matrix), editable in admin;
 * - alert subscriptions and web-push subscriptions (mobile app / watch-ready alerts);
 * - ID product orders (QR cards, NFC wristbands) with Stripe or invoice payment.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medixa_organisations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('owner_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('abn', 20)->nullable();
            $table->string('phone', 40)->nullable();
            $table->timestamps();
        });

        Schema::create('medixa_organisation_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organisation_id')->constrained('medixa_organisations')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('level');
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['organisation_id', 'user_id']);
        });

        Schema::table('medixa_participants', function (Blueprint $table) {
            $table->foreignId('organisation_id')->nullable()->after('owner_user_id')
                ->constrained('medixa_organisations')->nullOnDelete();
        });

        // Invitations can be to one participant OR to a whole organisation (team).
        Schema::table('medixa_invitations', function (Blueprint $table) {
            $table->foreignId('organisation_id')->nullable()->after('participant_id')
                ->constrained('medixa_organisations')->cascadeOnDelete();
        });
        Schema::table('medixa_invitations', function (Blueprint $table) {
            $table->unsignedBigInteger('participant_id')->nullable()->change();
        });

        Schema::create('medixa_template_sections', function (Blueprint $table) {
            $table->id();
            $table->string('section_key', 64)->unique();
            $table->boolean('is_enabled')->default(true);
            $table->text('permissions')->nullable(); // JSON {level: [view,create,edit,delete]}; null = config default
            $table->unsignedSmallInteger('sort')->default(0);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('medixa_alert_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participant_id')->constrained('medixa_participants')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->boolean('on_scan')->default(false);           // a logged-in user scanned the ID
            $table->boolean('on_emergency')->default(true);       // public emergency view / "alert carers"
            $table->boolean('on_incident_note')->default(true);   // care note with category incident
            $table->boolean('via_email')->default(true);
            $table->boolean('via_push')->default(true);
            $table->timestamps();
            $table->unique(['participant_id', 'user_id']);
        });

        Schema::create('medixa_push_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('endpoint');
            $table->string('endpoint_hash', 64)->unique();
            $table->string('public_key')->nullable();  // p256dh
            $table->string('auth_token')->nullable();  // auth
            $table->string('content_encoding', 16)->default('aes128gcm');
            $table->string('device_name')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });

        Schema::create('medixa_orders', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('organisation_id')->nullable()->constrained('medixa_organisations')->nullOnDelete();
            $table->string('status', 32)->default('pending_payment'); // pending_payment, awaiting_invoice, paid, in_production, shipped, cancelled
            $table->string('payment_method', 16)->default('invoice');  // stripe | invoice
            $table->unsignedInteger('subtotal_cents')->default(0);
            $table->unsignedInteger('shipping_cents')->default(0);
            $table->unsignedInteger('gst_cents')->default(0);
            $table->unsignedInteger('total_cents')->default(0);
            $table->string('currency', 3)->default('AUD');
            $table->string('ship_name')->nullable();
            $table->text('ship_address')->nullable();
            $table->string('ship_phone', 40)->nullable();
            $table->string('stripe_session_id')->nullable()->index();
            $table->string('stripe_payment_intent')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->string('tracking_number')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('medixa_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('medixa_orders')->cascadeOnDelete();
            $table->foreignId('participant_id')->nullable()->constrained('medixa_participants')->nullOnDelete();
            $table->string('product', 32); // keys of config('medixa.products')
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->unsignedInteger('unit_cents');
            $table->unsignedInteger('line_cents');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medixa_order_items');
        Schema::dropIfExists('medixa_orders');
        Schema::dropIfExists('medixa_push_subscriptions');
        Schema::dropIfExists('medixa_alert_subscriptions');
        Schema::dropIfExists('medixa_template_sections');
        Schema::table('medixa_invitations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('organisation_id');
        });
        Schema::table('medixa_participants', function (Blueprint $table) {
            $table->dropConstrainedForeignId('organisation_id');
        });
        Schema::dropIfExists('medixa_organisation_members');
        Schema::dropIfExists('medixa_organisations');
    }
};
