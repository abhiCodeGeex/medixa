<?php

namespace App\Http\Controllers\Medixa;

use App\Http\Controllers\Controller;
use App\Models\Medixa\Patient;
use App\Services\Medixa\AccessLogger;
use App\Services\Medixa\SectionChangeNotifier;
use App\Services\Medixa\SectionEntries;
use App\Services\Medixa\SectionPermissions;
use App\Services\Medixa\SectionPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

/**
 * One entry at a time in a list section (Medications, Allergies, Red Alerts, ...): the full list
 * with filters and pages, and add / change / delete (forms open in a modal on the profile and on
 * the list). Also the section's own fields (e.g. Blood type), saved on their own.
 *
 * After saving, the user returns to where they came from: the list page (same filters / page) or
 * the profile with the section open (#sec-{key}).
 */
class SectionEntryController extends Controller
{
    public const PER_PAGE = 10;

    public function __construct(private readonly SectionPermissions $perms) {}

    public function index(Request $request, Patient $patient, string $section): View|RedirectResponse
    {
        $def = $this->listDefinition($section);
        abort_unless($this->perms->canView($request->user(), $patient, $section), 403);

        $row = SectionEntries::ensure($patient->section($section));
        $all = SectionEntries::sorted($section, (array) ($row->data ?? []));
        $fields = SectionEntries::fields($section);

        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'from' => $this->dateParam($request->query('from')),
            'to' => $this->dateParam($request->query('to')),
            'f' => [],
        ];
        foreach ($fields as $field) {
            if (($field['type'] ?? 'text') === 'select') {
                $value = (string) data_get($request->query('f'), $field['name'], '');
                if (in_array($value, (array) ($field['options'] ?? []), true)) {
                    $filters['f'][$field['name']] = $value;
                }
            }
        }

        $matches = array_values(array_filter($all, function (array $entry) use ($filters, $fields): bool {
            if ($filters['q'] !== '') {
                $text = '';
                foreach ($fields as $field) {
                    $text .= ' '.SectionPresenter::display((string) ($field['type'] ?? 'text'), $entry['values'][$field['name']] ?? null);
                }
                if (mb_stripos($text, $filters['q']) === false) {
                    return false;
                }
            }
            foreach ($filters['f'] as $name => $value) {
                if ((string) ($entry['values'][$name] ?? '') !== $value) {
                    return false;
                }
            }
            $day = $entry['created_at']?->copy()->setTimezone(config('app.timezone'))->toDateString();
            if ($filters['from'] !== null && ($day === null || $day < $filters['from'])) {
                return false;
            }
            if ($filters['to'] !== null && ($day === null || $day > $filters['to'])) {
                return false;
            }

            return true;
        }));

        $page = max(1, $request->integer('page', 1));
        $last = max(1, (int) ceil(count($matches) / self::PER_PAGE));
        if ($page > $last) {
            // e.g. the last entry of the last page was deleted
            return redirect()->to($this->listUrl($patient, $section, ['page' => $last] + $request->except('page')));
        }

        $entries = new LengthAwarePaginator(
            array_slice($matches, ($page - 1) * self::PER_PAGE, self::PER_PAGE),
            count($matches),
            self::PER_PAGE,
            $page,
            ['path' => $request->url(), 'query' => $request->except('page')],
        );

        return view('medixa.patients.sections.entries', [
            'patient' => $patient,
            'sectionKey' => $section,
            'def' => $def,
            'data' => (array) ($row->data ?? []),
            'fields' => $fields,
            'entries' => $entries,
            'total' => count($all),
            'filters' => $filters,
            'filtered' => $filters['q'] !== '' || $filters['from'] || $filters['to'] || $filters['f'] !== [],
            'canEdit' => $this->perms->canEdit($request->user(), $patient, $section),
        ]);
    }

    public function store(Request $request, Patient $patient, string $section, AccessLogger $logger, SectionChangeNotifier $notifier): RedirectResponse
    {
        $def = $this->listDefinition($section);
        $this->authorizeEdit($request, $patient, $section);

        $values = $this->validatedEntry($request, $patient, $section, $def, 'new');
        if ($values instanceof RedirectResponse) {
            return $values;
        }

        $row = $patient->section($section);
        $entry = SectionEntries::make($values, $request->user());
        $result = SectionEntries::write($row, $request->user(), function (array $items) use ($entry): ?array {
            if (count($items) >= SectionEntries::MAX) {
                return null;
            }
            $items[] = $entry;

            return $items;
        });
        if ($result === null) {
            return $this->back($request, $patient, $section)
                ->with('status', 'This section is full ('.SectionEntries::MAX.' entries). Delete one to add another.');
        }

        $title = SectionEntries::title($section, $values);
        $logger->log($patient, 'edit_section', $section, 'portal', 'Added: '.$title);
        $notifier->sectionSaved($patient, $section, $request->user(), $result[0], $result[1]);

        return $this->back($request, $patient, $section)
            ->with('status', ($def['items']['label'] ?? 'Entry').' added.');
    }

    public function update(Request $request, Patient $patient, string $section, string $entry, AccessLogger $logger, SectionChangeNotifier $notifier): RedirectResponse
    {
        $def = $this->listDefinition($section);
        $this->authorizeEdit($request, $patient, $section);
        $row = SectionEntries::ensure($patient->section($section));
        abort_unless($this->exists($row->data, $entry), 404);

        $values = $this->validatedEntry($request, $patient, $section, $def, $entry);
        if ($values instanceof RedirectResponse) {
            return $values;
        }

        $result = SectionEntries::write($row, $request->user(), function (array $items) use ($entry, $values): ?array {
            foreach ($items as $i => $item) {
                if (($item['_id'] ?? null) === $entry) {
                    $meta = array_intersect_key($item, array_flip(SectionEntries::META));
                    $items[$i] = $values + ['_updated_at' => now()->toIso8601String()] + $meta;

                    return $items;
                }
            }

            return null;
        });
        abort_if($result === null, 404);

        $logger->log($patient, 'edit_section', $section, 'portal', 'Changed: '.SectionEntries::title($section, $values));
        $notifier->sectionSaved($patient, $section, $request->user(), $result[0], $result[1]);

        return $this->back($request, $patient, $section)
            ->with('status', ($def['items']['label'] ?? 'Entry').' updated.');
    }

    public function destroy(Request $request, Patient $patient, string $section, string $entry, AccessLogger $logger, SectionChangeNotifier $notifier): RedirectResponse
    {
        $def = $this->listDefinition($section);
        $this->authorizeEdit($request, $patient, $section);
        $row = SectionEntries::ensure($patient->section($section));

        $removed = null;
        $result = SectionEntries::write($row, $request->user(), function (array $items) use ($entry, &$removed): ?array {
            foreach ($items as $i => $item) {
                if (($item['_id'] ?? null) === $entry) {
                    $removed = $item;
                    array_splice($items, $i, 1);

                    return $items;
                }
            }

            return null;
        });
        abort_if($result === null, 404);

        $title = SectionEntries::title($section, array_diff_key((array) $removed, array_flip(SectionEntries::META)));
        $logger->log($patient, 'edit_section', $section, 'portal', 'Deleted: '.$title);
        $notifier->sectionSaved($patient, $section, $request->user(), $result[0], $result[1]);

        return $this->back($request, $patient, $section)
            ->with('status', ($def['items']['label'] ?? 'Entry').' deleted.');
    }

    /** Save the section's own fields (not its entries, not its files). */
    public function updateFields(Request $request, Patient $patient, string $section, AccessLogger $logger, SectionChangeNotifier $notifier): RedirectResponse
    {
        $def = config('medixa.sections.'.$section);
        abort_if(! is_array($def) || ! empty($def['records']), 404);
        $this->authorizeEdit($request, $patient, $section);

        $fields = array_values(array_filter((array) ($def['fields'] ?? []), fn (array $f): bool => ($f['type'] ?? 'text') !== 'files'));
        abort_if($fields === [], 404);

        $validator = Validator::make($request->all(), SectionController::fieldRules($fields), [], self::attributes($fields));
        if ($validator->fails()) {
            return $this->back($request, $patient, $section)
                ->withErrors($validator, 'fields')->withInput()->with('fields_modal', $section);
        }

        $row = SectionEntries::ensure($patient->section($section));
        $old = (array) ($row->data ?? []);
        $data = $old;
        foreach ($fields as $field) {
            $data[$field['name']] = SectionController::value($field['type'] ?? 'text', $request->input($field['name']), $request->has($field['name']));
        }
        $row->update(['data' => $data, 'updated_by' => $request->user()->id]);

        $logger->log($patient, 'edit_section', $section, 'portal', SectionController::hasData($old) ? null : 'Created');
        $notifier->sectionSaved($patient, $section, $request->user(), $old, $data);

        return $this->back($request, $patient, $section)
            ->with('status', ($def['label'] ?? $section).' saved.');
    }

    /** Readable field names in error messages. @return array<string, string> */
    public static function attributes(array $fields): array
    {
        $out = [];
        foreach ($fields as $field) {
            $out[$field['name']] = $field['label'];
        }

        return $out;
    }

    /**
     * The entry's cleaned values, or a redirect back to the open modal with the errors.
     *
     * @return array<string, mixed>|RedirectResponse
     */
    private function validatedEntry(Request $request, Patient $patient, string $section, array $def, string $entry): array|RedirectResponse
    {
        $fields = SectionEntries::fields($section);
        $validator = Validator::make($request->all(), SectionController::fieldRules($fields), [], self::attributes($fields));

        $values = [];
        foreach ($fields as $field) {
            $values[$field['name']] = SectionController::value($field['type'] ?? 'text', $request->input($field['name']), $request->has($field['name']));
        }
        $validator->after(function ($v) use ($section, $values, $def): void {
            // Only when no field has its own error (e.g. a missing required field says enough).
            if ($v->errors()->isEmpty() && ! SectionEntries::hasValues($section, $values)) {
                $v->errors()->add('entry', 'Fill in at least one field of the '.strtolower($def['items']['label'] ?? 'entry').'.');
            }
        });

        if ($validator->fails()) {
            return $this->back($request, $patient, $section)
                ->withErrors($validator, 'entry')->withInput()
                ->with('entry_modal', ['section' => $section, 'entry' => $entry]);
        }

        return $values;
    }

    /** Back to the list page this came from (same filters and page), else the profile with the section open. */
    private function back(Request $request, Patient $patient, string $section): RedirectResponse
    {
        $return = (string) $request->input('return_to', '');
        $list = route('medixa.patients.sections.entries.index', [$patient, $section]);
        if ($return !== '' && ($return === $list || str_starts_with($return, $list.'?'))) {
            return redirect()->to($return);
        }

        return redirect()->to(route('medixa.patients.show', $patient).'#sec-'.$section);
    }

    private function listUrl(Patient $patient, string $section, array $query): string
    {
        return route('medixa.patients.sections.entries.index', [$patient, $section] + array_filter($query, fn ($v) => $v !== null && $v !== '' && $v !== []));
    }

    private function exists(?array $data, string $entry): bool
    {
        foreach ((array) (($data ?? [])['items'] ?? []) as $item) {
            if (is_array($item) && ($item['_id'] ?? null) === $entry) {
                return true;
            }
        }

        return false;
    }

    private function dateParam(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        try {
            return Carbon::createFromFormat('!Y-m-d', $value)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    private function authorizeEdit(Request $request, Patient $patient, string $section): void
    {
        abort_unless($this->perms->canEdit($request->user(), $patient, $section), 403);
    }

    /** A list section's definition; 404 for unknown keys, care notes and sections without entries. */
    private function listDefinition(string $key): array
    {
        $def = config('medixa.sections.'.$key);
        abort_if(! is_array($def) || ! empty($def['records']) || SectionEntries::fields($key) === [], 404);

        return $def;
    }
}
