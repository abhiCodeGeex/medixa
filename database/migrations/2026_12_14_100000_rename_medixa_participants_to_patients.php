<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * "Participant" is "patient" everywhere in Medixa (14 Dec 2026). Databases created before then have
 * medixa_participant* tables and participant_id columns; this renames them and the stored names that
 * mention the old word (access-log action, saved notifications). New databases are already created
 * with the new names (the earlier migrations were updated), so every step checks first.
 */
return new class extends Migration
{
    private const TABLES = [
        'medixa_participants' => 'medixa_patients',
        'medixa_participant_sections' => 'medixa_patient_sections',
        'medixa_participant_user' => 'medixa_patient_user',
    ];

    private const COLUMN_TABLES = [
        'medixa_access_logs',
        'medixa_alert_subscriptions',
        'medixa_care_notes',
        'medixa_invitations',
        'medixa_order_items',
        'medixa_patient_sections',
        'medixa_patient_user',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $from => $to) {
            if (Schema::hasTable($from) && ! Schema::hasTable($to)) {
                Schema::rename($from, $to);
            }
        }
        $this->renameColumns('participant_id', 'patient_id');

        if (Schema::hasTable('medixa_access_logs')) {
            DB::table('medixa_access_logs')->where('action', 'participant_created')->update(['action' => 'patient_created']);
        }

        if (Schema::hasTable('notifications')) {
            DB::table('notifications')->where('type', 'App\\Notifications\\Medixa\\ParticipantAlert')
                ->update(['type' => 'App\\Notifications\\Medixa\\PatientAlert']);
            DB::table('notifications')->where('data', 'like', '%articipant%')->update([
                'data' => DB::raw("REPLACE(REPLACE(data, 'participant', 'patient'), 'Participant', 'Patient')"),
            ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('notifications')) {
            DB::table('notifications')->where('type', 'App\\Notifications\\Medixa\\PatientAlert')
                ->update(['type' => 'App\\Notifications\\Medixa\\ParticipantAlert']);
        }

        if (Schema::hasTable('medixa_access_logs')) {
            DB::table('medixa_access_logs')->where('action', 'patient_created')->update(['action' => 'participant_created']);
        }

        $this->renameColumns('patient_id', 'participant_id');
        foreach (self::TABLES as $from => $to) {
            if (Schema::hasTable($to) && ! Schema::hasTable($from)) {
                Schema::rename($to, $from);
            }
        }
    }

    /** Columns are renamed while the tables carry their new (medixa_patient*) names. */
    private function renameColumns(string $from, string $to): void
    {
        foreach (self::COLUMN_TABLES as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, $from) && ! Schema::hasColumn($table, $to)) {
                Schema::table($table, fn ($blueprint) => $blueprint->renameColumn($from, $to));
            }
        }
    }
};
