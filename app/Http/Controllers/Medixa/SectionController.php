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

/** Edit one template section of a participant (form built from config('medixa.sections')). */
class SectionController extends Controller
{
    public function edit(Request $request, Participant $participant, string $section): View
    {
        $def = $this->definition($section);
        abort_unless(app(SectionPermissions::class)->canEdit($request->user(), $participant, $section), 403);

        return view('medixa.participants.sections.edit', [
            'participant' => $participant,
            'sectionKey' => $section,
            'def' => $def,
            'data' => (array) ($participant->section($section)->data ?? []),
        ]);
    }

    public function update(Request $request, Participant $participant, string $section, AccessLogger $logger): RedirectResponse
    {
        $def = $this->definition($section);
        abort_unless(app(SectionPermissions::class)->canEdit($request->user(), $participant, $section), 403);

        $request->validate($this->rules($def['fields']));

        $row = $participant->section($section);
        $old = (array) ($row->data ?? []);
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
        $logger->log($participant, 'edit_section', $section, 'portal');

        return redirect()->route('medixa.participants.show', $participant)
            ->with('status', ($def['label'] ?? $section).' saved.');
    }

    public function download(Request $request, Participant $participant, string $section, string $field, int $index): StreamedResponse
    {
        $def = $this->definition($section);
        abort_unless(app(SectionPermissions::class)->canView($request->user(), $participant, $section), 403);
        abort_unless(collect($def['fields'])->contains(fn ($f) => $f['name'] === $field && ($f['type'] ?? '') === 'files'), 404);

        $file = ((array) ($participant->section($section)->data[$field] ?? []))[$index] ?? null;
        abort_if(! $file || ! Storage::disk('local')->exists($file['path']), 404);

        return Storage::disk('local')->download($file['path'], $file['name']);
    }

    /** Section definition; 404 for unknown keys and record sections (care notes). */
    private function definition(string $key): array
    {
        $def = config('medixa.sections.'.$key);
        abort_if(! is_array($def) || ! empty($def['records']), 404);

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
