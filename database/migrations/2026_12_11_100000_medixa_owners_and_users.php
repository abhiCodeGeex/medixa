<?php

use App\Services\Medixa\AccountConversion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Owners, users and patients (docs/owners-patients-spec.md) replace levels 1-4 and teams.
 *
 * users: care_account (owner | user), owner_id (a user's owner), care_role (family | carer |
 * doctor) and can_edit ("Edit Profile") for all of the user's patients, care_disabled_at (admin disabled the owner), and the
 * owner's business details (business_name, abn, phone: an owner is the organisation).
 * medixa_participant_user: now "patient assigned to user" (level no longer used).
 * medixa_invitations: owner and user invitations (kind, user_id, owner_id, role, can_edit).
 *
 * Existing accounts and grants are converted by AccountConversion (report in the log and output).
 * Organisation tables and columns stay (unused) so nothing is lost.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('care_account', 16)->nullable()->index();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('care_role', 16)->nullable();
            $table->boolean('can_edit')->default(false);
            $table->timestamp('care_disabled_at')->nullable();
            // An owner is the organisation: business details on the owner record.
            $table->string('business_name')->nullable();
            $table->string('abn', 20)->nullable();
            $table->string('phone', 40)->nullable();
        });

        Schema::table('medixa_participant_user', function (Blueprint $table) {
            $table->unsignedTinyInteger('level')->nullable()->change();
        });

        Schema::table('medixa_invitations', function (Blueprint $table) {
            $table->string('kind', 16)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->foreignId('owner_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('role', 16)->nullable();
            $table->boolean('can_edit')->default(false);
        });
        Schema::table('medixa_invitations', function (Blueprint $table) {
            $table->unsignedTinyInteger('level')->nullable()->change();
        });

        $report = app(AccountConversion::class)->run();

        Log::info('Medixa owners/users conversion', $report);
        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            foreach ($report as $line) {
                echo '  '.$line.PHP_EOL;
            }
        }
    }

    public function down(): void
    {

        Schema::table('medixa_invitations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropConstrainedForeignId('owner_id');
            $table->dropColumn(['kind', 'role', 'can_edit']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('owner_id');
            $table->dropIndex(['care_account']);
            $table->dropColumn(['care_account', 'care_role', 'can_edit', 'care_disabled_at', 'business_name', 'abn', 'phone']);
        });
        // Levels are not restored: converted grants keep a null level.
    }
};
