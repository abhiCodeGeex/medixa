<?php

namespace App\Http\Controllers\Medixa;

use App\Events\Medixa\CareNoteAdded;
use App\Http\Controllers\Controller;
use App\Models\Medixa\CareNote;
use App\Models\Medixa\Patient;
use App\Services\Medixa\AccessLogger;
use App\Services\Medixa\SectionPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Care notes: everyone with access to the patient (owner and assigned users) reads and adds notes;
 * a note is changed or deleted by its author or the owner.
 */
class CareNoteController extends Controller
{
    /** ASSUMPTION until the client confirms the category list. */
    public const CATEGORIES = [
        'general' => 'General',
        'health' => 'Health',
        'incident' => 'Incident',
        'medication' => 'Medication',
        'behaviour' => 'Behaviour',
    ];

    /** Notes a page on a patient's notes list. */
    public const PER_PAGE = 10;

    public function __construct(private readonly SectionPermissions $perms) {}

    private static function day(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) && strtotime($value) !== false ? $value : null;
    }

    public function index(Request $request, Patient $patient): View|RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->perms->canReadNotes($user, $patient), 403);

        // Filters: type (a category, or "notes" = every category but incidents), text, date added.
        $types = ['notes' => 'All but incidents'] + self::CATEGORIES;
        $filters = [
            'type' => array_key_exists((string) $request->query('type'), $types) ? (string) $request->query('type') : '',
            'q' => trim((string) $request->query('q', '')),
            'from' => self::day($request->query('from')),
            'to' => self::day($request->query('to')),
        ];

        $query = $patient->careNotes()->with('author')
            ->when($filters['type'] === 'notes', fn ($q) => $q->where('category', '!=', 'incident'))
            ->when($filters['type'] !== '' && $filters['type'] !== 'notes', fn ($q) => $q->where('category', $filters['type']))
            ->when($filters['from'] !== null, fn ($q) => $q->where('created_at', '>=', $filters['from'].' 00:00:00'))
            ->when($filters['to'] !== null, fn ($q) => $q->where('created_at', '<=', $filters['to'].' 23:59:59'))
            ->latest()->latest('id');

        if ($filters['q'] === '') {
            $notes = $query->paginate(self::PER_PAGE)->withQueryString();
        } else {
            // Note text is encrypted: search it after decrypting.
            $matches = $query->get()->filter(fn (CareNote $note): bool => mb_stripos((string) $note->body, $filters['q']) !== false)->values();
            $page = max(1, $request->integer('page', 1));
            $notes = new LengthAwarePaginator(
                $matches->forPage($page, self::PER_PAGE)->values(), $matches->count(), self::PER_PAGE, $page,
                ['path' => $request->url(), 'query' => $request->except('page')],
            );
        }

        if ($notes->currentPage() > max(1, $notes->lastPage())) {
            return redirect()->to($notes->url($notes->lastPage()));
        }

        return view('medixa.care-notes.patient', [
            'patient' => $patient,
            'notes' => $notes,
            'filters' => $filters,
            'filtered' => $filters['type'] !== '' || $filters['q'] !== '' || $filters['from'] || $filters['to'],
            'types' => $types,
            'total' => $patient->careNotes()->count(),
            'canAdd' => $this->perms->canAddNotes($user, $patient),
            'isOwner' => $this->perms->isOwner($user, $patient),
            'categories' => self::CATEGORIES,
        ]);
    }

    public function store(Request $request, Patient $patient, AccessLogger $logger): RedirectResponse
    {
        abort_unless($this->perms->canAddNotes($request->user(), $patient), 403);

        $data = $this->validated($request);

        $note = CareNote::query()->create([
            'patient_id' => $patient->id,
            'user_id' => $request->user()->id,
            'category' => $data['category'],
            'body' => $data['body'],
        ]);

        $logger->log($patient, 'care_note_added', null, null, self::CATEGORIES[$data['category']].' note');
        CareNoteAdded::dispatch($note);

        return redirect()->route('medixa.patients.notes.index', $patient)->with('status', 'Care note added.');
    }

    public function edit(Request $request, Patient $patient, CareNote $note): View
    {
        $this->authorizeNote($request, $patient, $note);

        return view('medixa.care-notes.edit', [
            'patient' => $patient,
            'note' => $note,
            'categories' => self::CATEGORIES,
        ]);
    }

    public function update(Request $request, Patient $patient, CareNote $note, AccessLogger $logger): RedirectResponse
    {
        $this->authorizeNote($request, $patient, $note);

        $data = $this->validated($request);
        $note->update(['category' => $data['category'], 'body' => $data['body']]);

        $logger->log($patient, 'care_note_updated', null, null, self::CATEGORIES[$data['category']].' note #'.$note->id);

        return redirect()->route('medixa.patients.notes.index', $patient)->with('status', 'Care note updated.');
    }

    public function destroy(Request $request, Patient $patient, CareNote $note, AccessLogger $logger): RedirectResponse
    {
        $this->authorizeNote($request, $patient, $note);

        $label = (self::CATEGORIES[$note->category] ?? ucfirst((string) $note->category)).' note #'.$note->id;
        $note->delete();

        $logger->log($patient, 'care_note_deleted', null, null, $label);

        return redirect()->route('medixa.patients.notes.index', $patient)->with('status', 'Care note deleted.');
    }

    /** The note must belong to the patient (404); only its author or the owner may change it (403). */
    private function authorizeNote(Request $request, Patient $patient, CareNote $note): void
    {
        abort_unless((int) $note->patient_id === (int) $patient->id, 404);
        abort_unless($this->perms->canModifyNote($request->user(), $patient, $note->user_id), 403);
    }

    /** @return array{category: string, body: string} */
    private function validated(Request $request): array
    {
        return $request->validate([
            'category' => ['required', Rule::in(array_keys(self::CATEGORIES))],
            'body' => ['required', 'string', 'max:5000'],
        ]);
    }

    /** Sidebar page: latest 50 notes across every patient the user can open. */
    public function all(Request $request): View
    {
        $user = $request->user();

        $patients = Patient::query()->accessibleBy($user)->orderBy('first_name')->orderBy('last_name')->get();

        $ids = $patients->modelKeys();
        $selected = $request->integer('patient') ?: null;
        if ($selected !== null && ! in_array($selected, $ids, true)) {
            $selected = null;
        }

        $notes = $ids === [] ? collect() : CareNote::query()
            ->with(['author', 'patient'])
            ->whereIn('patient_id', $selected !== null ? [$selected] : $ids)
            ->latest()->latest('id')
            ->limit(50)
            ->get();

        return view('medixa.care-notes.index', [
            'patients' => $patients,
            'notes' => $notes,
            'selected' => $selected,
            'categories' => self::CATEGORIES,
        ]);
    }
}
