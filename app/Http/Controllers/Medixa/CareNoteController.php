<?php

namespace App\Http\Controllers\Medixa;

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
 * Care notes. Governed by the 'care_notes' section: view permission = read notes,
 * edit permission = add notes.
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

    public function __construct(private readonly SectionPermissions $perms) {}

    public function index(Request $request, Participant $participant): View
    {
        abort_unless($this->perms->canView($request->user(), $participant, 'care_notes'), 403);

        $notes = $participant->careNotes()->with('author')->latest()->latest('id')->paginate(30);

        return view('medixa.care-notes.participant', [
            'participant' => $participant,
            'notes' => $notes,
            'canAdd' => $this->perms->canEdit($request->user(), $participant, 'care_notes'),
            'categories' => self::CATEGORIES,
        ]);
    }

    public function store(Request $request, Participant $participant, AccessLogger $logger): RedirectResponse
    {
        abort_unless($this->perms->canEdit($request->user(), $participant, 'care_notes'), 403);

        $data = $request->validate([
            'category' => ['required', Rule::in(array_keys(self::CATEGORIES))],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        CareNote::query()->create([
            'participant_id' => $participant->id,
            'user_id' => $request->user()->id,
            'category' => $data['category'],
            'body' => $data['body'],
        ]);

        $logger->log($participant, 'care_note_added', 'care_notes', null, self::CATEGORIES[$data['category']].' note');

        return redirect()->route('medixa.participants.notes.index', $participant)->with('status', 'Care note added.');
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
