<?php

use App\Services\Medixa\Roles;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Access levels (1-4) become roles + "Edit Profile" (docs/mavira-spec.md, section 2):
 * Level 1 -> Family, Level 2 -> Carer, Level 3 -> Doctor with Edit Profile, Level 4 -> Manager.
 * Applies to direct grants, organisation (team) members and invitations; the level column is
 * dropped afterwards.
 */
return new class extends Migration
{
    private const TABLES = ['medixa_participant_user', 'medixa_organisation_members', 'medixa_invitations'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            if (! Schema::hasColumn($table, 'role')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->string('role', 16)->default(Roles::FAMILY)->after('level');
                    $t->boolean('can_edit')->default(false)->after('role');
                });
            }

            if (Schema::hasColumn($table, 'level')) {
                foreach ([1, 2, 3, 4] as $level) {
                    [$role, $canEdit] = Roles::fromLevel($level);
                    DB::table($table)->where('level', $level)->update(['role' => $role, 'can_edit' => $canEdit]);
                }
                // Anything above 4 (never expected) is a manager; anything else stays Family.
                DB::table($table)->where('level', '>', 4)->update(['role' => Roles::MANAGER, 'can_edit' => true]);

                Schema::table($table, function (Blueprint $t) {
                    $t->dropColumn('level');
                });
            }
        }

        // Owners are always managers.
        $owners = DB::table('medixa_participants')->select('id', 'owner_user_id')->get();
        foreach ($owners as $participant) {
            DB::table('medixa_participant_user')
                ->where('participant_id', $participant->id)
                ->where('user_id', $participant->owner_user_id)
                ->update(['role' => Roles::MANAGER, 'can_edit' => true]);
        }
        foreach (DB::table('medixa_organisations')->select('id', 'owner_user_id')->get() as $organisation) {
            DB::table('medixa_organisation_members')
                ->where('organisation_id', $organisation->id)
                ->where('user_id', $organisation->owner_user_id)
                ->update(['role' => Roles::MANAGER, 'can_edit' => true]);
        }
    }

    public function down(): void
    {
        $levels = [Roles::FAMILY => 1, Roles::CARER => 2, Roles::DOCTOR => 3, Roles::MANAGER => 4];

        foreach (self::TABLES as $table) {
            if (! Schema::hasColumn($table, 'level')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->unsignedTinyInteger('level')->default(1)->after('role');
                });
            }
            foreach ($levels as $role => $level) {
                DB::table($table)->where('role', $role)->update(['level' => $level]);
            }
            Schema::table($table, function (Blueprint $t) {
                $t->dropColumn(['role', 'can_edit']);
            });
        }
    }
};
