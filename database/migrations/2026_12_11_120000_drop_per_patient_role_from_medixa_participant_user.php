<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Role and Edit Profile are on the user (docs/owners-patients-spec.md 6c, final). A short-lived
 * version of 2026_12_11_100000 added per-patient `role` / `can_edit` to medixa_participant_user on
 * some local databases; drop them where they exist (no-op everywhere else).
 */
return new class extends Migration
{
    public function up(): void
    {
        $columns = array_values(array_filter(['role', 'can_edit'], fn (string $c): bool => Schema::hasColumn('medixa_participant_user', $c)));

        if ($columns !== []) {
            Schema::table('medixa_participant_user', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }

    public function down(): void
    {
        // Not restored: the role lives on the user.
    }
};
