<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mavira Health Phase 1 completion:
 * - organisations (provider accounts) with members holding a level on all the organisation's patients;
 * - template-wide section settings (enabled + default permission matrix), editable in admin;
 * - alert subscriptions and web-push subscriptions (mobile app / watch-ready alerts);
 * - ID product orders (QR cards, NFC wristbands) with Stripe or invoice payment.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mavira_organisations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('owner_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('abn', 20)->nullable();
            $table->string('phone', 40)->nullable();
            $table->timestamps();
        });

        Schema::create('mavira_organisation_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organisation_id')->constrained('mavira_organisations')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('level');
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['organisation_id', 'user_id']);
        });

        Schema::table('mavira_patients', function (Blueprint $table) {
            $table->foreignId('organisation_id')->nullable()->after('owner_user_id')
                ->constrained('mavira_organisations')->nullOnDelete();
        });

        // Invitations can be to one patient OR to a whole organisation (team).
        Schema::table('mavira_invitations', function (Blueprint $table) {
            $table->foreignId('organisation_id')->nullable()->after('patient_id')
                ->constrained('mavira_organisations')->cascadeOnDelete();
        });
        Schema::table('mavira_invitations', function (Blueprint $table) {
            $table->unsignedBigInteger('patient_id')->nullable()->change();
        });

        Schema::create('mavira_template_sections', function (Blueprint $table) {
            $table->id();
            $table->string('section_key', 64)->unique();
            $table->boolean('is_enabled')->default(true);
            $table->text('permissions')->nullable(); // JSON {level: [view,create,edit,delete]}; null = config default
            $table->unsignedSmallInteger('sort')->default(0);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('mavira_alert_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('mavira_patients')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->boolean('on_scan')->default(false);           // a logged-in user scanned the ID
            $table->boolean('on_emergency')->default(true);       // public emergency view / "alert carers"
            $table->boolean('on_incident_note')->default(true);   // care note with category incident
            $table->boolean('via_email')->default(true);
            $table->boolean('via_push')->default(true);
            $table->timestamps();
            $table->unique(['patient_id', 'user_id']);
        });

        Schema::create('mavira_push_subscriptions', function (Blueprint $table) {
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

        Schema::create('mavira_orders', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('organisation_id')->nullable()->constrained('mavira_organisations')->nullOnDelete();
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

        Schema::create('mavira_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('mavira_orders')->cascadeOnDelete();
            $table->foreignId('patient_id')->nullable()->constrained('mavira_patients')->nullOnDelete();
            $table->string('product', 32); // keys of config('mavira.products')
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->unsignedInteger('unit_cents');
            $table->unsignedInteger('line_cents');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mavira_order_items');
        Schema::dropIfExists('mavira_orders');
        Schema::dropIfExists('mavira_push_subscriptions');
        Schema::dropIfExists('mavira_alert_subscriptions');
        Schema::dropIfExists('mavira_template_sections');
        Schema::table('mavira_invitations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('organisation_id');
        });
        Schema::table('mavira_patients', function (Blueprint $table) {
            $table->dropConstrainedForeignId('organisation_id');
        });
        Schema::dropIfExists('mavira_organisation_members');
        Schema::dropIfExists('mavira_organisations');
    }
};
