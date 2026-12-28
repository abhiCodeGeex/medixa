<?php

namespace App\Services\Mavira;

use App\Models\Mavira\PatientSection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * One-off move of section data from the former section layout into the patient sections
 * (docs/owners-patients-spec.md, section 4: "Existing section data is moved..."). Used by the
 * 2026_12_11_110000 migration.
 *
 *   Personal + NDIS plan + Healthcare contacts -> Patient Details
 *   Documents (files)                          -> Patient Details > Documents
 *   Daily support & communication              -> Communication / Personal Care / Diagnosis
 *   Medical conditions                         -> Diagnosis / Personal Care / High Risk
 *   Emergency information                      -> Emergency Contacts / High Risk
 *   Allergies, Medications (same keys)         -> converted in place to list items
 *
 * Old rows of renamed sections are kept, renamed to "legacy_<key>", so nothing is lost (values
 * without a new home, e.g. NDIS goals and specialists, stay there) and a second run does nothing.
 * Values already in a new section are never overwritten; list items are appended. Data is
 * encrypted, so everything goes through the PatientSection model.
 */
class LegacySectionData
{
    public const LEGACY_PREFIX = 'legacy_';

    /** Former section keys that no longer exist. */
    public const RENAMED = ['personal', 'emergency', 'medical', 'healthcare_contacts', 'ndis', 'support_needs', 'documents'];

    /** Former keys kept with a new (list) layout. */
    public const RESHAPED = ['allergies', 'medications'];

    /** @return int number of patients whose sections were converted */
    public function run(): int
    {
        $ids = PatientSection::query()
            ->whereIn('section_key', [...self::RENAMED, ...self::RESHAPED])
            ->distinct()
            ->pluck('patient_id');

        foreach ($ids as $id) {
            try {
                DB::transaction(fn () => $this->convert((int) $id));
            } catch (\Throwable $e) {
                // Best effort: e.g. data encrypted with another APP_KEY. The old rows stay as they are.
                Log::warning('Mavira Health: could not move section data of patient #'.$id, ['error' => $e->getMessage()]);
            }
        }

        return $ids->count();
    }

    public function convert(int $patientId): void
    {
        /** @var Collection<string, PatientSection> $rows */
        $rows = PatientSection::query()->where('patient_id', $patientId)->get()->keyBy('section_key');

        $old = fn (string $key): array => (array) ($rows->get($key)?->data ?? []);
        $personal = $old('personal');
        $ndis = $old('ndis');
        $contacts = $old('healthcare_contacts');
        $support = $old('support_needs');
        $medical = $old('medical');
        $emergency = $old('emergency');

        // target => [field => value, ..., 'items' => [...]], plus the old sections each drew from.
        $targets = [];
        $sources = [];
        $put = function (string $target, string $field, mixed $value, string $source) use (&$targets, &$sources): void {
            if (! self::filled($value)) {
                return;
            }
            $targets[$target][$field] = is_string($value) ? trim($value) : $value;
            $sources[$target][$source] = true;
        };
        $item = function (string $target, array $item, string $source) use (&$targets, &$sources): void {
            $item = array_filter($item, fn ($v) => self::filled($v));
            if ($item === []) {
                return;
            }
            $targets[$target]['items'][] = self::fitItem($target, $item);
            $sources[$target][$source] = true;
        };

        // Patient Details (NDIS plan dates, manager, coordinator and goals have no field any more:
        // they stay in the kept legacy_ndis row)
        foreach (['preferred_name', 'gender', 'phone', 'address', 'language', 'interpreter_needed'] as $f) {
            $put('details', $f, $personal[$f] ?? null, 'personal');
        }
        $put('details', 'ndis_number', $ndis['ndis_number'] ?? null, 'ndis');
        $files = array_values(array_filter((array) ($old('documents')['files'] ?? []), 'is_array'));
        if ($files !== []) {
            $targets['details']['documents'] = $files;
            $sources['details']['documents'] = true;
        }
        foreach (['gp_name', 'gp_phone', 'preferred_hospital', 'medicare_number'] as $f) {
            $put('details', $f, $contacts[$f] ?? null, 'healthcare_contacts');
        }

        // Daily support & communication
        $put('communication', 'how_they_communicate', $support['communication'] ?? null, 'support_needs');
        $put('personal_care', 'personal_care', $support['personal_care'] ?? null, 'support_needs');
        $put('personal_care', 'daily_routines', $support['routines'] ?? null, 'support_needs');
        $put('diagnosis', 'behaviour_support', $support['behaviour_support'] ?? null, 'support_needs');
        $put('diagnosis', 'triggers', $support['triggers'] ?? null, 'support_needs');
        $put('diagnosis', 'calming_strategies', $support['calming'] ?? null, 'support_needs');

        // Medical conditions
        $put('diagnosis', 'clinical_diagnoses', $medical['conditions'] ?? null, 'medical');
        $put('personal_care', 'mobility', $medical['mobility'] ?? null, 'medical');
        $put('personal_care', 'eating_drinking', $medical['dietary'] ?? null, 'medical');
        if (self::filled($medical['seizure_plan'] ?? null)) {
            $item('high_risk', [
                'condition' => self::filled($medical['conditions'] ?? null) ? $medical['conditions'] : 'Health management plan',
                'risk_plan' => $medical['seizure_plan'],
            ], 'medical');
        }

        // Emergency information
        $item('emergency_contacts', [
            'name' => $emergency['contact_name'] ?? null,
            'relationship' => $emergency['contact_relationship'] ?? null,
            'phone' => $emergency['contact_phone'] ?? null,
        ], 'emergency');
        $put('high_risk', 'blood_type', $emergency['blood_type'] ?? null, 'emergency');
        $put('high_risk', 'advance_care_directive', $emergency['advance_care_directive'] ?? null, 'emergency');
        if (self::filled($emergency['notes'] ?? null)) {
            $item('high_risk', ['condition' => 'Emergency notes', 'risk_plan' => $emergency['notes']], 'emergency');
        }

        foreach ($targets as $target => $values) {
            // A hidden former section hides its new home (documents alone never hide Patient Details).
            $hidden = collect(array_keys($sources[$target] ?? []))
                ->reject(fn (string $source): bool => $source === 'documents')
                ->contains(fn (string $source): bool => $rows->has($source) && ! self::wasVisible($rows->get($source)));
            $this->merge($patientId, $target, $values, $hidden, $rows->get($target));
        }

        // Allergies / Medications: same key, list layout.
        foreach (self::RESHAPED as $key) {
            $row = $rows->get($key);
            if ($row && is_array($row->data) && ! array_key_exists('items', $row->data)) {
                $row->update(['data' => $key === 'allergies' ? self::allergies($row->data) : self::medications($row->data)]);
            }
        }

        // Keep the old rows (renamed) so nothing is lost and the move runs only once.
        foreach (self::RENAMED as $key) {
            $row = $rows->get($key);
            if ($row && ! PatientSection::query()->where('patient_id', $patientId)->where('section_key', self::LEGACY_PREFIX.$key)->exists()) {
                $row->update(['section_key' => self::LEGACY_PREFIX.$key]);
            }
        }
    }

    /** Fill blank fields of the target section and append list items; never overwrite. */
    private function merge(int $patientId, string $target, array $values, bool $hidden, ?PatientSection $row): void
    {
        $row ??= PatientSection::query()->firstOrNew(['patient_id' => $patientId, 'section_key' => $target]);
        $data = (array) ($row->data ?? []);

        foreach ($values as $field => $value) {
            if ($field === 'items') {
                $existing = array_values((array) ($data['items'] ?? []));
                foreach ($value as $new) {
                    if (! in_array($new, $existing, false)) {
                        $existing[] = $new;
                    }
                }
                $data['items'] = $existing;
            } elseif (! self::filled($data[$field] ?? null)) {
                $data[$field] = $value;
            }
        }

        // Values of sections that are entry lists now become an entry; every entry gets its id / date.
        $row->data = SectionEntries::normalize($target, $data);
        if ($hidden) {
            $row->visibility = array_merge((array) ($row->visibility ?? []), [SectionPermissions::SHOW => false]);
        }
        $row->save();
    }

    /** Former Allergies section -> one allergy item + the auto-injector tick. */
    public static function allergies(array $old): array
    {
        $new = ['adrenaline_autoinjector' => (bool) filter_var($old['adrenaline_autoinjector'] ?? false, FILTER_VALIDATE_BOOLEAN), 'items' => []];

        if (self::filled($old['allergies'] ?? null) || self::filled($old['reaction'] ?? null) || self::filled($old['severity'] ?? null)) {
            $new['items'][] = self::fitItem('allergies', array_filter([
                'allergen' => self::filled($old['allergies'] ?? null) ? trim((string) $old['allergies']) : 'Not specified',
                'reaction' => $old['reaction'] ?? null,
                'severity' => $old['severity'] ?? null,
            ], fn ($v) => self::filled($v)));
        }

        return $new;
    }

    /** Former Medications section -> one item per line of "current medications". */
    public static function medications(array $old): array
    {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($old['current'] ?? '')) ?: [])));
        $options = (array) (collect((array) config('mavira.sections.medications.items.fields', []))->firstWhere('name', 'given_by')['options'] ?? []);
        $givenBy = in_array($old['administered_by'] ?? null, $options, true)
            ? $old['administered_by'] : null;
        $notes = self::filled($old['pharmacy'] ?? null) ? 'Pharmacy: '.trim((string) $old['pharmacy']) : null;

        if ($lines === [] && (self::filled($old['schedule'] ?? null) || $notes)) {
            $lines = ['Not specified'];
        }

        $items = [];
        foreach ($lines as $i => $line) {
            $items[] = self::fitItem('medications', array_filter([
                'medicine' => $line,
                'when' => $old['schedule'] ?? null,
                'given_by' => $givenBy,
                'notes' => $i === 0 ? $notes : null,
            ], fn ($v) => self::filled($v)));
        }

        return ['items' => $items];
    }

    /**
     * Text fields of an item hold 255 characters at most: a longer value is shortened and kept in
     * full in the item's first long-text field, so the section can still be saved later.
     */
    public static function fitItem(string $sectionKey, array $item): array
    {
        $fields = (array) config('mavira.sections.'.$sectionKey.'.items.fields', []);
        $long = collect($fields)->first(fn ($f) => ($f['type'] ?? 'text') === 'textarea')['name'] ?? null;

        foreach ($fields as $field) {
            $name = $field['name'];
            $value = $item[$name] ?? null;
            if (in_array($field['type'] ?? 'text', ['text', 'phone'], true) && is_string($value) && mb_strlen($value) > 255) {
                $item[$name] = mb_substr($value, 0, 250).'…';
                if ($long !== null) {
                    $item[$long] = trim(($item[$long] ?? '')."\n".$field['label'].': '.$value);
                }
            }
        }

        return $item;
    }

    private static function wasVisible(PatientSection $row): bool
    {
        $raw = $row->getAttributes();

        return ! array_key_exists('is_visible', $raw) || (bool) $raw['is_visible'];
    }

    private static function filled(mixed $value): bool
    {
        return $value === true || (! is_bool($value) && filled($value));
    }
}
