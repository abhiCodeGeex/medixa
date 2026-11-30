<?php

namespace App\Http\Controllers\Medixa;

use App\Http\Controllers\Controller;
use App\Models\Medixa\Participant;
use App\Services\Medixa\AccessLogger;
use App\Services\Medixa\SectionPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Fill / edit / clear one template section of a participant (form built from config('medixa.sections')).
 *
 * Actions: create = fill an empty section or add files, edit = change existing values,
 * delete = clear the section or remove files.
 */
class SectionController extends Controller
{
    public function __construct(private readonly SectionPermissions $perms) {}

    public function edit(Request $request, Participant $participant, string $section): View
    {
        $def = $this->definition($section);
        $data = (array) ($participant->section($section)->data ?? []);
        $this->authorizeWrite($request, $participant, $section, $data, $def);

        return view('medixa.participants.sections.edit', [
            'participant' => $participant,
            'sectionKey' => $section,
            'def' => $def,
            'data' => $data,
            'actions' => $this->perms->actionsFor($request->user(), $participant, $section),
        ]);
    }

    public function update(Request $request, Participant $participant, string $section, AccessLogger $logger): RedirectResponse
    {
        $def = $this->definition($section);
        $row = $participant->section($section);
        $old = (array) ($row->data ?? []);
        $this->authorizeWrite($request, $participant, $section, $old, $def);

        $request->validate($this->rules($def['fields']));

        // Removing stored files needs delete.
        $removing = collect($def['fields'])
            ->filter(fn ($f) => ($f['type'] ?? '') === 'files')
            ->contains(fn ($f) => array_filter((array) $request->input('remove_'.$f['name'], []), fn ($v) => $v !== null && $v !== '') !== []);
        abort_if($removing && ! $this->perms->canDelete($request->user(), $participant, $section), 403);

        $data = [];

        foreach ($def['fields'] as $field) {
            $name = $field['name'];
            $type = $field['type'] ?? 'text';

            if ($type === 'boolean') {
                $data[$name] = $request->boolean($name);
            } elseif ($type === 'files') {
                $data[$name] = $this->files($request, $participant, $name, (array) ($old[$name] ?? []));
            } else {
                $value = $request->input($name);
                $data[$name] = is_string($value) ? trim($value) : $value;
            }
        }

        $row->update(['data' => $data, 'updated_by' => $request->user()->id]);
        $logger->log($participant, 'edit_section', $section, 'portal', self::hasData($old) ? null : 'Created');

        return redirect()->route('medixa.participants.show', $participant)
            ->with('status', ($def['label'] ?? $section).' saved.');
    }

    /** Clear the section: wipe its data and delete its stored files (delete action). */
    public function destroy(Request $request, Participant $participant, string $section, AccessLogger $logger): RedirectResponse
    {
        $def = $this->definition($section);
        abort_unless($this->perms->canDelete($request->user(), $participant, $section), 403);

        $row = $participant->section($section);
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
        $logger->log($participant, 'edit_section', $section, 'portal', 'Cleared');

        return redirect()->route('medixa.participants.show', $participant)
            ->with('status', ($def['label'] ?? $section).' cleared.');
    }

    public function download(Request $request, Participant $participant, string $section, string $field, int $index): StreamedResponse
    {
        $def = $this->definition($section);
        abort_unless($this->perms->canView($request->user(), $participant, $section), 403);
        abort_unless(collect($def['fields'])->contains(fn ($f) => $f['name'] === $field && ($f['type'] ?? '') === 'files'), 404);

        $file = ((array) ($participant->section($section)->data[$field] ?? []))[$index] ?? null;
        abort_if(! $file || ! Storage::disk('local')->exists($file['path']), 404);

        return Storage::disk('local')->download($file['path'], $file['name']);
    }

    /** True when the section holds any value (false booleans and blanks do not count). */
    public static function hasData(?array $data): bool
    {
        foreach ((array) $data as $value) {
            if ($value === true || (! is_bool($value) && filled($value))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Empty section: create (or edit). Section with data: edit - except a files-only section
     * (Documents), where create may keep adding files.
     */
    private function authorizeWrite(Request $request, Participant $participant, string $section, array $data, array $def): void
    {
        $user = $request->user();
        $filesOnly = $def['fields'] !== [] && collect($def['fields'])->every(fn ($f) => ($f['type'] ?? '') === 'files');
        $allowed = self::hasData($data) && ! $filesOnly
            ? $this->perms->canEdit($user, $participant, $section)
            : $this->perms->canWrite($user, $participant, $section);

        abort_unless($allowed, 403);
    }

    /** Section definition; 404 for unknown keys, sections off in the template and record sections (care notes). */
    private function definition(string $key): array
    {
        $def = config('medixa.sections.'.$key);
        abort_if(! is_array($def) || ! empty($def['records']) || ! SectionPermissions::isEnabledInTemplate($key), 404);

        return $def + ['fields' => []];
    }

    /** @return array<string, mixed> */
    private function rules(array $fields): array
    {
        $rules = [];
        foreach ($fields as $field) {
            $name = $field['name'];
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

    /** Existing files minus removed ones, plus new uploads. */
    private function files(Request $request, Participant $participant, string $name, array $existing): array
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
                'path' => $upload->store('medixa/participants/'.$participant->id, 'local'),
                'size' => $upload->getSize(),
                'uploaded_at' => now()->toIso8601String(),
            ];
        }

        return $kept;
    }
}
