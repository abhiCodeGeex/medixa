<?php

namespace App\Http\Controllers\Medixa;

use App\Http\Controllers\Controller;
use App\Models\Medixa\Patient;
use App\Services\Medixa\AccessLogger;
use App\Services\Medixa\SectionChangeNotifier;
use App\Services\Medixa\SectionEntries;
use App\Services\Medixa\SectionPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Fill / edit / clear one section of a patient (form built from config('medixa.sections')):
 * plain fields and, for list sections, repeatable rows (stored as data['items']).
 *
 * The owner may edit every section; a user needs "Edit Profile" and must be able to see the
 * section (SectionPermissions::canEdit). Editing includes adding, changing and removing.
 * Changes to Red Alerts / High Risk Health Conditions are sent to the patient's other accounts
 * (SectionChangeNotifier: email + bell).
 */
class SectionController extends Controller
{
    /** Most rows a list section holds. */
    public const MAX_ITEMS = SectionEntries::MAX;

    public function __construct(private readonly SectionPermissions $perms) {}

    public function edit(Request $request, Patient $patient, string $section): View
    {
        $def = $this->definition($section);
        $this->authorizeEdit($request, $patient, $section);
        $data = (array) (SectionEntries::ensure($patient->section($section))->data ?? []);

        return view('medixa.patients.sections.edit', [
            'patient' => $patient,
            'sectionKey' => $section,
            'def' => $def,
            'data' => $data,
            'items' => array_values((array) ($data['items'] ?? [])),
            'itemDef' => $def['items'] ?? null,
        ]);
    }

    public function update(Request $request, Patient $patient, string $section, AccessLogger $logger, SectionChangeNotifier $notifier): RedirectResponse
    {
        $def = $this->definition($section);
        $this->authorizeEdit($request, $patient, $section);
        $row = SectionEntries::ensure($patient->section($section));
        $old = (array) ($row->data ?? []);
        $oldItems = collect((array) ($old['items'] ?? []))->filter(fn ($item): bool => is_array($item))->keyBy('_id')->all();

        // Rows left completely empty are dropped (that is also how a row is removed without JS).
        if (! empty($def['items'])) {
            $request->merge(['items' => self::nonEmptyItems((array) $request->input('items', []), $def['items']['fields'])]);
        }

        $request->validate(self::fieldRules($def['fields']) + $this->itemRules($def['items'] ?? null), [], $this->attributes($def));

        $data = [];
        foreach ($def['fields'] as $field) {
            $name = $field['name'];
            $type = $field['type'] ?? 'text';

            if ($type === 'files') {
                $data[$name] = $this->files($request, $patient, $name, (array) ($old[$name] ?? []));
            } else {
                $data[$name] = self::value($type, $request->input($name), $request->has($name));
            }
        }

        if (! empty($def['items'])) {
            $data['items'] = [];
            foreach ((array) $request->input('items', []) as $input) {
                $item = [];
                foreach ($def['items']['fields'] as $field) {
                    $item[$field['name']] = self::value($field['type'] ?? 'text', $input[$field['name']] ?? null, array_key_exists($field['name'], (array) $input));
                }
                // An existing row keeps its id and added time; a new row gets new ones.
                $previous = $oldItems[(string) ($input['_id'] ?? '')] ?? null;
                if ($previous !== null) {
                    $meta = array_intersect_key($previous, array_flip(SectionEntries::META));
                    $changed = array_diff_key($previous, $meta) != $item;
                    $item += ['_updated_at' => $changed ? now()->toIso8601String() : ($meta['_updated_at'] ?? null)] + $meta;
                } else {
                    $item = SectionEntries::make($item, $request->user());
                }
                $data['items'][] = $item;
            }
        }

        $row->update(['data' => $data, 'updated_by' => $request->user()->id]);
        $logger->log($patient, 'edit_section', $section, 'portal', self::hasData($old) ? null : 'Created');
        $notifier->sectionSaved($patient, $section, $request->user(), $old, $data);

        return redirect()->to(route('medixa.patients.show', $patient).'#sec-'.$section)
            ->with('status', ($def['label'] ?? $section).' saved.');
    }

    /** Clear the section: wipe its data and delete its stored files. */
    public function destroy(Request $request, Patient $patient, string $section, AccessLogger $logger, SectionChangeNotifier $notifier): RedirectResponse
    {
        $def = $this->definition($section);
        $this->authorizeEdit($request, $patient, $section);

        $row = $patient->section($section);
        $old = (array) ($row->data ?? []);

        foreach ($def['fields'] as $field) {
            if (($field['type'] ?? '') === 'files') {
                foreach ((array) ($old[$field['name']] ?? []) as $file) {
                    if (! empty($file['path'])) {
                        Storage::disk('local')->delete($file['path']);
                    }
                }
            }
        }

        $row->update(['data' => null, 'updated_by' => $request->user()->id]);
        $logger->log($patient, 'edit_section', $section, 'portal', 'Cleared');
        $notifier->sectionSaved($patient, $section, $request->user(), $old, null);

        return redirect()->to(route('medixa.patients.show', $patient).'#sec-'.$section)
            ->with('status', ($def['label'] ?? $section).' cleared.');
    }

    public function download(Request $request, Patient $patient, string $section, string $field, int $index): StreamedResponse
    {
        $def = $this->definition($section);
        abort_unless($this->perms->canView($request->user(), $patient, $section), 403);
        abort_unless(collect($def['fields'])->contains(fn ($f) => $f['name'] === $field && ($f['type'] ?? '') === 'files'), 404);

        $file = ((array) ($patient->section($section)->data[$field] ?? []))[$index] ?? null;
        abort_if(! $file || ! Storage::disk('local')->exists($file['path']), 404);

        return Storage::disk('local')->download($file['path'], $file['name']);
    }

    /** True when the section holds any value (false booleans, blanks and empty lists do not count). */
    public static function hasData(?array $data): bool
    {
        foreach ((array) $data as $key => $value) {
            if ($key === 'items') {
                if (array_filter((array) $value, fn ($item) => is_array($item) && self::hasData($item)) !== []) {
                    return true;
                }

                continue;
            }
            if ($value === true || (! is_bool($value) && filled($value))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Rows that hold at least one value, re-indexed.
     *
     * @param  array<int|string, mixed>  $items
     * @param  list<array<string, mixed>>  $fields
     * @return list<array<string, mixed>>
     */
    public static function nonEmptyItems(array $items, array $fields): array
    {
        $out = [];
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }
            foreach ($fields as $field) {
                $value = $item[$field['name']] ?? null;
                if (($field['type'] ?? 'text') === 'boolean' ? filter_var($value, FILTER_VALIDATE_BOOLEAN) : filled(is_string($value) ? trim($value) : $value)) {
                    $out[] = $item;

                    continue 2;
                }
            }
        }

        return $out;
    }

    private function authorizeEdit(Request $request, Patient $patient, string $section): void
    {
        abort_unless($this->perms->canEdit($request->user(), $patient, $section), 403);
    }

    /** Section definition; 404 for unknown keys and record sections (care notes). */
    private function definition(string $key): array
    {
        $def = config('medixa.sections.'.$key);
        abort_if(! is_array($def) || ! empty($def['records']), 404);

        return $def + ['fields' => []];
    }

    public static function value(string $type, mixed $value, bool $present): mixed
    {
        if ($type === 'boolean') {
            return $present && filter_var($value, FILTER_VALIDATE_BOOLEAN);
        }

        return is_string($value) ? trim($value) : $value;
    }

    /** Validation rules of config fields. @return array<string, mixed> */
    public static function fieldRules(array $fields, string $prefix = ''): array
    {
        $rules = [];
        foreach ($fields as $field) {
            $name = $prefix.$field['name'];
            $req = ! empty($field['required']) ? 'required' : 'nullable';

            switch ($field['type'] ?? 'text') {
                case 'textarea':
                    $rules[$name] = [$req, 'string', 'max:5000'];
                    break;
                case 'date':
                    $rules[$name] = [$req, 'date'];
                    break;
                case 'select':
                    $rules[$name] = [$req, Rule::in((array) ($field['options'] ?? []))];
                    break;
                case 'boolean':
                    $rules[$name] = ['nullable', 'boolean'];
                    break;
                case 'email':
                    $rules[$name] = [$req, 'email', 'max:255'];
                    break;
                case 'phone':
                    $rules[$name] = [$req, 'string', 'max:40', 'regex:/^[0-9 +()\-]*$/'];
                    break;
                case 'files':
                    $rules[$name] = ['nullable', 'array', 'max:10'];
                    $rules[$name.'.*'] = ['file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,doc,docx'];
                    $rules['remove_'.$name] = ['nullable', 'array'];
                    break;
                default:
                    $rules[$name] = [$req, 'string', 'max:255'];
            }
        }

        return $rules;
    }

    /** @return array<string, mixed> */
    private function itemRules(?array $itemDef): array
    {
        if (empty($itemDef['fields'])) {
            return [];
        }

        return ['items' => ['nullable', 'array', 'max:'.self::MAX_ITEMS]]
            + self::fieldRules($itemDef['fields'], 'items.*.');
    }

    /** Readable names in error messages ("The Medicine field is required."). @return array<string, string> */
    private function attributes(array $def): array
    {
        $out = [];
        foreach ($def['fields'] as $field) {
            $out[$field['name']] = $field['label'];
        }
        foreach ((array) ($def['items']['fields'] ?? []) as $field) {
            $out['items.*.'.$field['name']] = $field['label'];
        }

        return $out;
    }

    /** Existing files minus removed ones, plus new uploads. */
    private function files(Request $request, Patient $patient, string $name, array $existing): array
    {
        $remove = array_map('intval', (array) $request->input('remove_'.$name, []));
        $kept = [];

        foreach (array_values($existing) as $i => $file) {
            if (in_array($i, $remove, true)) {
                Storage::disk('local')->delete($file['path']);
            } else {
                $kept[] = $file;
            }
        }

        foreach ((array) $request->file($name, []) as $upload) {
            if (! $upload instanceof UploadedFile) {
                continue;
            }
            $kept[] = [
                'name' => $upload->getClientOriginalName(),
                'path' => $upload->store('medixa/patients/'.$patient->id, 'local'),
                'size' => $upload->getSize(),
                'uploaded_at' => now()->toIso8601String(),
            ];
        }

        return $kept;
    }
}
