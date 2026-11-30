<?php

namespace App\Http\Resources\Medixa;

use App\Models\Medixa\Participant;
use App\Services\Medixa\SectionPermissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/**
 * Participant with the sections the user may view. Each section: key, label, actions,
 * fields [{name, label, type, value, display}]. File fields list {name, download_url}
 * (download_url is the website route, session-authenticated; left out when the route does
 * not exist). Record sections (care notes) have no fields and records: true.
 *
 * @mixin Participant
 */
class ParticipantDetailResource extends ParticipantResource
{
    public function toArray(Request $request): array
    {
        $perms = app(SectionPermissions::class);
        $user = $request->user();
        $participant = $this->resource;
        $participant->loadMissing('sections');

        $sections = [];
        foreach ($perms->viewableSections($user, $participant) as $key) {
            $definition = (array) config('medixa.sections.'.$key, []);
            $data = (array) ($participant->sections->firstWhere('section_key', $key)?->data ?? []);
            $fields = [];

            foreach ((array) ($definition['fields'] ?? []) as $field) {
                $fields[] = $this->field($key, $field, $data[$field['name']] ?? null);
            }

            $sections[] = [
                'key' => $key,
                'label' => (string) ($definition['label'] ?? $key),
                'emergency' => (bool) ($definition['emergency'] ?? false),
                'records' => (bool) ($definition['records'] ?? false),
                'actions' => $perms->actionsFor($user, $participant, $key),
                'fields' => $fields,
            ];
        }

        return parent::toArray($request) + [
            'date_of_birth' => $participant->date_of_birth?->toDateString(),
            'can_manage' => $perms->canManage($user, $participant),
            'web_url' => Route::has('medixa.participants.show') ? route('medixa.participants.show', $participant->id) : null,
            'sections' => $sections,
        ];
    }

    /** @param array<string, mixed> $field */
    private function field(string $sectionKey, array $field, mixed $value): array
    {
        $type = (string) ($field['type'] ?? 'text');
        $out = ['name' => $field['name'], 'label' => (string) $field['label'], 'type' => $type];

        if ($type === 'files') {
            $files = [];
            foreach (array_values((array) ($value ?? [])) as $index => $file) {
                if (! is_array($file)) {
                    continue;
                }
                $item = ['name' => (string) ($file['name'] ?? 'File '.($index + 1))];
                if (Route::has('medixa.participants.sections.download')) {
                    $item['download_url'] = route('medixa.participants.sections.download', [
                        'participant' => $this->id, 'section' => $sectionKey, 'field' => $field['name'], 'index' => $index,
                    ]);
                }
                $files[] = $item;
            }

            return $out + ['value' => $files, 'display' => $files === [] ? null : count($files).' file'.(count($files) === 1 ? '' : 's')];
        }

        if ($value === null || $value === '' || $value === []) {
            return $out + ['value' => null, 'display' => null];
        }

        if ($type === 'boolean') {
            $bool = filter_var($value, FILTER_VALIDATE_BOOLEAN);

            return $out + ['value' => $bool, 'display' => $bool ? 'Yes' : 'No'];
        }

        return $out + ['value' => $value, 'display' => is_array($value) ? implode(', ', $value) : (string) $value];
    }
}
