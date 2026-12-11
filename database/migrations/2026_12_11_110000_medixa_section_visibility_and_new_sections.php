<?php

use App\Services\Medixa\LegacySectionData;
use App\Services\Medixa\SectionPermissions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Section visibility per audience replaces the per-level permission matrices
 * (docs/mavira-spec.md, section 2): each section has the ticks show / public / family / carer /
 * doctor, as template defaults (medixa_template_sections.visibility) and per-participant
 * overrides (medixa_participant_sections.visibility, only the ticks that differ).
 *
 * The section layout changes too (section 3): existing data is moved into the new sections by
 * LegacySectionData (through the model, because the data is encrypted). A section hidden on a
 * participant stays hidden (show off); old permission matrices are not carried over - the new
 * sections start from the template ticks.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['medixa_participant_sections', 'medixa_template_sections'] as $table) {
            if (! Schema::hasColumn($table, 'visibility')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->text('visibility')->nullable(); // JSON {show, public, family, carer, doctor}
                });
            }
        }

        // Hidden sections that keep their key stay hidden.
        if (Schema::hasColumn('medixa_participant_sections', 'is_visible')) {
            DB::table('medixa_participant_sections')
                ->where('is_visible', false)
                ->whereIn('section_key', array_keys((array) config('medixa.sections', [])))
                ->update(['visibility' => json_encode([SectionPermissions::SHOW => false])]);
        }

        // Move the data of the former sections (reads is_visible for sections that moved).
        app(LegacySectionData::class)->run();

        // Template: rows of former sections go; a section switched off becomes "Show" off;
        // positions start again from the new config order.
        $keys = array_keys((array) config('medixa.sections', []));
        DB::table('medixa_template_sections')->whereNotIn('section_key', $keys)->delete();
        if (Schema::hasColumn('medixa_template_sections', 'is_enabled')) {
            DB::table('medixa_template_sections')->where('is_enabled', false)
                ->update(['visibility' => json_encode([SectionPermissions::SHOW => false])]);
        }
        DB::table('medixa_template_sections')->update(['sort' => 0]);

        $this->dropColumns('medixa_participant_sections', ['is_visible', 'permissions']);
        $this->dropColumns('medixa_template_sections', ['is_enabled', 'permissions']);
        SectionPermissions::flushTemplateCache();
    }

    public function down(): void
    {
        Schema::table('medixa_participant_sections', function (Blueprint $t) {
            $t->boolean('is_visible')->default(true);
            $t->text('permissions')->nullable();
        });
        Schema::table('medixa_template_sections', function (Blueprint $t) {
            $t->boolean('is_enabled')->default(true);
            $t->text('permissions')->nullable();
        });
        // Moved data is not moved back; the legacy_* rows still hold the former values.
        $this->dropColumns('medixa_participant_sections', ['visibility']);
        $this->dropColumns('medixa_template_sections', ['visibility']);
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
