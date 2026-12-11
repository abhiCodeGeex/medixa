<?php

namespace App\Http\Controllers\Medixa;

use App\Events\Medixa\CareNoteAdded;
use App\Http\Controllers\Controller;
use App\Models\Medixa\CareNote;
use App\Models\Medixa\Participant;
use App\Services\Medixa\AccessLogger;
use App\Services\Medixa\SectionPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Care notes (the 'care_notes' record section): every authorised user (any role) reads and adds
 * notes; a note is changed or deleted by its author or a Manager.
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

    private const SECTION = 'care_notes';

    public function __construct(private readonly SectionPermissions $perms) {}

    public function index(Request $request, Participant $participant): View
    {
        $user = $request->user();
        abort_unless($this->perms->canView($user, $participant, self::SECTION), 403);

        $notes = $participant->careNotes()->with('author')->latest()->latest('id')->paginate(30);

        return view('medixa.care-notes.participant', [
            'participant' => $participant,
            'notes' => $notes,
            'canAdd' => $this->perms->canAddRecords($user, $participant),
            // Managers change / delete every note; others only their own.
            'canManageNotes' => $this->perms->canManage($user, $participant),
            'categories' => self::CATEGORIES,
        ]);
    }

    public function store(Request $request, Participant $participant, AccessLogger $logger): RedirectResponse
    {
        abort_unless($this->perms->canAddRecords($request->user(), $participant), 403);

        $data = $this->validated($request);

        $note = CareNote::query()->create([
            'participant_id' => $participant->id,
            'user_id' => $request->user()->id,
            'category' => $data['category'],
            'body' => $data['body'],
        ]);

        $logger->log($participant, 'care_note_added', self::SECTION, null, self::CATEGORIES[$data['category']].' note');
        CareNoteAdded::dispatch($note);

        return redirect()->route('medixa.participants.notes.index', $participant)->with('status', 'Care note added.');
    }

    public function edit(Request $request, Participant $participant, CareNote $note): View
    {
        $this->authorizeNote($request, $participant, $note);

        return view('medixa.care-notes.edit', [
            'participant' => $participant,
            'note' => $note,
            'categories' => self::CATEGORIES,
        ]);
    }

    public function update(Request $request, Participant $participant, CareNote $note, AccessLogger $logger): RedirectResponse
    {
        $this->authorizeNote($request, $participant, $note);

        $data = $this->validated($request);
        $note->update(['category' => $data['category'], 'body' => $data['body']]);

        $logger->log($participant, 'care_note_updated', self::SECTION, null, self::CATEGORIES[$data['category']].' note #'.$note->id);

        return redirect()->route('medixa.participants.notes.index', $participant)->with('status', 'Care note updated.');
    }

    public function destroy(Request $request, Participant $participant, CareNote $note, AccessLogger $logger): RedirectResponse
    {
        $this->authorizeNote($request, $participant, $note);

        $label = (self::CATEGORIES[$note->category] ?? ucfirst((string) $note->category)).' note #'.$note->id;
        $note->delete();

        $logger->log($participant, 'care_note_deleted', self::SECTION, null, $label);

        return redirect()->route('medixa.participants.notes.index', $participant)->with('status', 'Care note deleted.');
    }

    /** The note must belong to the participant (404); only its author or a Manager may change it (403). */
    private function authorizeNote(Request $request, Participant $participant, CareNote $note): void
    {
        abort_unless((int) $note->participant_id === (int) $participant->id, 404);
        abort_unless($this->perms->canModifyRecord($request->user(), $participant, $note->user_id), 403);
    }

    /** @return array{category: string, body: string} */
    private function validated(Request $request): array
    {
        return $request->validate([
            'category' => ['required', Rule::in(array_keys(self::CATEGORIES))],
            'body' => ['required', 'string', 'max:5000'],
        ]);
    }

    /** Sidebar page: latest 50 notes across every participant the user may read notes for. */
    public function all(Request $request): View
    {
        $user = $request->user();

        $participants = Participant::query()->accessibleBy($user)->orderBy('first_name')->orderBy('last_name')->get()
            ->filter(fn (Participant $p): bool => $this->perms->canView($user, $p, 'care_notes'))
            ->values();

        $ids = $participants->modelKeys();
        $selected = $request->integer('participant') ?: null;
        if ($selected !== null && ! in_array($selected, $ids, true)) {
            $selected = null;
        }

        $notes = $ids === [] ? collect() : CareNote::query()
            ->with(['author', 'participant'])
            ->whereIn('participant_id', $selected !== null ? [$selected] : $ids)
            ->latest()->latest('id')
            ->limit(50)
            ->get();

        return view('medixa.care-notes.index', [
            'participants' => $participants,
            'notes' => $notes,
            'selected' => $selected,
            'categories' => self::CATEGORIES,
        ]);
    }
}
