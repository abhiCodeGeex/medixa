<?php

use App\Services\Mavira\LegacySectionData;
use App\Services\Mavira\SectionPermissions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Section visibility per audience replaces the per-level permission matrices
 * (docs/owners-patients-spec.md, section 4): each section has the ticks show / public / family /
 * carer / doctor, as template defaults (mavira_template_sections.visibility) and per-patient
 * overrides (mavira_patient_sections.visibility, only the ticks that differ).
 *
 * The section layout changes too: existing data is moved into the new sections by
 * LegacySectionData (through the model, because the data is encrypted). A section hidden on a
 * patient stays hidden (show off); old permission matrices are not carried over - the new
 * sections start from the template ticks.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['mavira_patient_sections', 'mavira_template_sections'] as $table) {
            if (! Schema::hasColumn($table, 'visibility')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->text('visibility')->nullable(); // JSON {show, public, family, carer, doctor}
                });
            }
        }

        // Hidden sections that keep their key stay hidden.
        if (Schema::hasColumn('mavira_patient_sections', 'is_visible')) {
            DB::table('mavira_patient_sections')
                ->where('is_visible', false)
                ->whereIn('section_key', array_keys((array) config('mavira.sections', [])))
                ->update(['visibility' => json_encode([SectionPermissions::SHOW => false])]);
        }

        // Move the data of the former sections (reads is_visible for sections that moved).
        app(LegacySectionData::class)->run();

        // Template: rows of former sections go; a section switched off becomes "Show" off;
        // positions start again from the new config order.
        $keys = array_keys((array) config('mavira.sections', []));
        DB::table('mavira_template_sections')->whereNotIn('section_key', $keys)->delete();
        if (Schema::hasColumn('mavira_template_sections', 'is_enabled')) {
            DB::table('mavira_template_sections')->where('is_enabled', false)
                ->update(['visibility' => json_encode([SectionPermissions::SHOW => false])]);
        }
        DB::table('mavira_template_sections')->update(['sort' => 0]);

        $this->dropColumns('mavira_patient_sections', ['is_visible', 'permissions']);
        $this->dropColumns('mavira_template_sections', ['is_enabled', 'permissions']);
        SectionPermissions::flushTemplateCache();
    }

    public function down(): void
    {
        Schema::table('mavira_patient_sections', function (Blueprint $t) {
            $t->boolean('is_visible')->default(true);
            $t->text('permissions')->nullable();
        });
        Schema::table('mavira_template_sections', function (Blueprint $t) {
            $t->boolean('is_enabled')->default(true);
            $t->text('permissions')->nullable();
        });
        // Moved data is not moved back; the legacy_* rows still hold the former values.
        $this->dropColumns('mavira_patient_sections', ['visibility']);
        $this->dropColumns('mavira_template_sections', ['visibility']);
    }

    /** @param list<string> $columns */
    private function dropColumns(string $table, array $columns): void
    {
        $existing = array_values(array_filter($columns, fn (string $c): bool => Schema::hasColumn($table, $c)));
        if ($existing !== []) {
            Schema::table($table, function (Blueprint $t) use ($existing) {
                $t->dropColumn($existing);
            });
        }
    }
};
