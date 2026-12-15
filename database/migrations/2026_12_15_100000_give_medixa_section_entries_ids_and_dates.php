<?php

use App\Models\Medixa\PatientSection;
use App\Services\Medixa\SectionEntries;
use Illuminate\Database\Migrations\Migration;

/**
 * Every list-section entry gets an id and an added time (SectionEntries meta), and the plain values
 * of Communication Preferences, Personal Care Requirements and Diagnosis (now entry lists) become
 * the first entry of their section. Data is encrypted, so this goes through the model.
 * Nothing to undo: the meta keys are ignored by older code.
 */
return new class extends Migration
{
    public function up(): void
    {
        $keys = array_keys(array_filter((array) config('medixa.sections', []), fn ($def) => ! empty($def['items']['fields'])));
        if ($keys === []) {
            return;
        }

        PatientSection::query()->whereIn('section_key', $keys)->whereNotNull('data')
            ->chunkById(200, function ($rows): void {
                foreach ($rows as $row) {
                    SectionEntries::ensure($row);
                }
            });
    }

    public function down(): void
    {
        // Kept on purpose (see above).
    }
};
