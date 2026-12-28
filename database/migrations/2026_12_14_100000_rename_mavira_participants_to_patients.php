<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * "Participant" is "patient" everywhere in Mavira Health (14 Dec 2026). Databases created before then have
 * mavira_participant* tables and participant_id columns; this renames them and the stored names that
 * mention the old word (access-log action, saved notifications). New databases are already created
 * with the new names (the earlier migrations were updated), so every step checks first.
 */
return new class extends Migration
{
    private const TABLES = [
        'mavira_participants' => 'mavira_patients',
        'mavira_participant_sections' => 'mavira_patient_sections',
        'mavira_participant_user' => 'mavira_patient_user',
    ];

    private const COLUMN_TABLES = [
        'mavira_access_logs',
        'mavira_alert_subscriptions',
        'mavira_care_notes',
        'mavira_invitations',
        'mavira_order_items',
        'mavira_patient_sections',
        'mavira_patient_user',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $from => $to) {
            if (Schema::hasTable($from) && ! Schema::hasTable($to)) {
                Schema::rename($from, $to);
            }
        }
        $this->renameColumns('participant_id', 'patient_id');

        if (Schema::hasTable('mavira_access_logs')) {
            DB::table('mavira_access_logs')->where('action', 'participant_created')->update(['action' => 'patient_created']);
        }

        if (Schema::hasTable('notifications')) {
            DB::table('notifications')->where('type', 'App\\Notifications\\Mavira\\ParticipantAlert')
                ->update(['type' => 'App\\Notifications\\Mavira\\PatientAlert']);
            DB::table('notifications')->where('data', 'like', '%articipant%')->update([
                'data' => DB::raw("REPLACE(REPLACE(data, 'participant', 'patient'), 'Participant', 'Patient')"),
            ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('notifications')) {
            DB::table('notifications')->where('type', 'App\\Notifications\\Mavira\\PatientAlert')
                ->update(['type' => 'App\\Notifications\\Mavira\\ParticipantAlert']);
        }

        if (Schema::hasTable('mavira_access_logs')) {
            DB::table('mavira_access_logs')->where('action', 'patient_created')->update(['action' => 'participant_created']);
        }

        $this->renameColumns('patient_id', 'participant_id');
        foreach (self::TABLES as $from => $to) {
            if (Schema::hasTable($to) && ! Schema::hasTable($from)) {
                Schema::rename($to, $from);
            }
        }
    }

    /** Columns are renamed while the tables carry their new (mavira_patient*) names. */
    private function renameColumns(string $from, string $to): void
    {
        foreach (self::COLUMN_TABLES as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, $from) && ! Schema::hasColumn($table, $to)) {
                Schema::table($table, fn ($blueprint) => $blueprint->renameColumn($from, $to));
            }
        }
    }
};
