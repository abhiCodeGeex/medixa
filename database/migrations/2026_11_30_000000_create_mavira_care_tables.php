<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mavira Health care app: patients, their template sections, who may see them (levels 1-4),
 * invitations, care notes and an audit/access log. Sensitive values are stored encrypted
 * by the models (encrypted casts), so the columns are plain text.
 */
return new class extends Migration
{
    public function up(): void
    {
        // A database from when the project was called Medixa: new empty tables would hide its patients.
        if (Schema::hasTable('medixa_patients') || Schema::hasTable('medixa_participants')) {
            throw new RuntimeException('This database still has the old medixa_* tables. Run `php artisan mavira:upgrade-database` first, then migrate.');
        }

        Schema::create('mavira_patients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('first_name');
            $table->string('last_name');
            $table->date('date_of_birth')->nullable();
            $table->string('photo_path')->nullable();
            $table->string('status', 32)->default('active');
            $table->string('id_type', 32)->default('qr');
            // Unguessable token encoded in the QR code / written to the NFC tag.
            $table->string('scan_token', 64)->unique();
            $table->boolean('id_active')->default(true);
            $table->timestamp('last_accessed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('mavira_patient_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('mavira_patients')->cascadeOnDelete();
            $table->string('section_key', 64);
            $table->text('data')->nullable();            // encrypted JSON
            $table->boolean('is_visible')->default(true); // show / hide toggle
            $table->text('permissions')->nullable();      // JSON {level: none|view|edit}; null = defaults
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['patient_id', 'section_key']);
        });

        Schema::create('mavira_patient_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('mavira_patients')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('level');
            $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['patient_id', 'user_id']);
        });

        Schema::create('mavira_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('mavira_patients')->cascadeOnDelete();
            $table->string('email');
            $table->unsignedTinyInteger('level');
            $table->string('token', 64)->unique();
            $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('mavira_care_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('mavira_patients')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('category', 32)->default('general');
            $table->text('body'); // encrypted
            $table->timestamps();
        });

        Schema::create('mavira_access_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->nullable()->constrained('mavira_patients')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 48);   // scan, view, edit_section, invite, access_changed, ...
            $table->string('method', 16)->nullable(); // qr, nfc, portal
            $table->string('section_key', 64)->nullable();
            $table->string('detail')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['patient_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mavira_access_logs');
        Schema::dropIfExists('mavira_care_notes');
        Schema::dropIfExists('mavira_invitations');
        Schema::dropIfExists('mavira_patient_user');
        Schema::dropIfExists('mavira_patient_sections');
        Schema::dropIfExists('mavira_patients');
    }
};
