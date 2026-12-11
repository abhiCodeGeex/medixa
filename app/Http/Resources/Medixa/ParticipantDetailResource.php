<?php

namespace App\Http\Resources\Medixa;

use App\Models\Medixa\Participant;
use App\Services\Medixa\SectionPermissions;
use App\Services\Medixa\SectionPresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/**
 * Patient with the sections the user may see (docs/owners-patients-spec.md, section 8).
 * Each section: key, label, description, list, can_edit, fields [{name, label, type, value,
 * display}], items [[{name, label, type, value, display}, ...], ...] (list sections), count
 * (list sections: number of items, else null); hidden: true for sections the owner sees but users
 * don't (Show off). File fields list {name, download_url} (website route, session-authenticated).
 * red_alerts / high_risk: one line per item, for the header boxes.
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
        $isOwner = $perms->isOwner($user, $participant);

        $sections = [];
        foreach ($perms->viewableSections($user, $participant) as $key) {
            $definition = (array) config('medixa.sections.'.$key, []);
            $row = $participant->sections->firstWhere('section_key', $key);
            $data = (array) ($row?->data ?? []);
            $isList = SectionPermissions::isList($key);

            $fields = [];
            foreach ((array) ($definition['fields'] ?? []) as $field) {
                $fields[] = $this->field($key, $field, $data[$field['name']] ?? null);
            }

            $items = [];
            if ($isList) {
                foreach (array_values(array_filter((array) ($data['items'] ?? []), 'is_array')) as $item) {
                    $values = [];
                    foreach ((array) $definition['items']['fields'] as $field) {
                        $values[] = $this->field($key, $field, $item[$field['name']] ?? null);
                    }
                    $items[] = $values;
                }
            }

            $section = [
                'key' => $key,
                'label' => (string) ($definition['label'] ?? $key),
                'description' => $definition['description'] ?? null,
                'list' => $isList,
                'can_edit' => $perms->canEdit($user, $participant, $key),
                'fields' => $fields,
                'items' => $items,
                'count' => $isList ? count($items) : null,
            ];
            if ($isOwner) {
                $section['hidden'] = ! $perms->visibilityFor($participant, $key, $row)[SectionPermissions::SHOW];
            }
            $sections[] = $section;
        }

        $viewable = array_column($sections, 'key');

        return parent::toArray($request) + [
            'date_of_birth' => $participant->date_of_birth?->toDateString(),
            'is_owner' => $isOwner,
            'web_url' => Route::has('medixa.participants.show') ? route('medixa.participants.show', $participant->id) : null,
            'sections' => $sections,
            'red_alerts' => in_array('red_alerts', $viewable, true) ? $this->lines($participant, 'red_alerts') : [],
            'high_risk' => in_array('high_risk', $viewable, true) ? $this->lines($participant, 'high_risk') : [],
        ];
    }

    /** One line per list item: "first field – second field". @return list<string> */
    private function lines(Participant $participant, string $key): array
    {
        $card = SectionPresenter::card($key, (array) ($participant->sections->firstWhere('section_key', $key)?->data ?? []));

        return array_map(
            fn (array $item): string => implode(' – ', array_column(array_slice($item, 0, 2), 'value')),
            $card['items'],
        );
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

        return $out + ['value' => $value, 'display' => SectionPresenter::display($type, $value)];
    }
}
