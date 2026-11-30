<?php

namespace App\Http\Controllers\Medixa;

use App\Http\Controllers\Controller;
use App\Models\Medixa\Participant;
use App\Models\Medixa\ParticipantAccess;
use App\Services\Medixa\AccessLogger;
use App\Services\Medixa\SectionPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ParticipantController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $q = trim((string) $request->query('q', ''));

        $participants = Participant::query()
            ->accessibleBy($user)
            ->when($q !== '', function ($query) use ($q): void {
                // Every word must match the first or last name ("Jane Sm" finds Jane Smith).
                foreach (preg_split('/\s+/', $q) as $word) {
                    $like = '%'.addcslashes($word, '%_\\').'%';
                    $query->where(fn ($w) => $w->where('first_name', 'like', $like)->orWhere('last_name', 'like', $like));
                }
            })
            ->orderBy('first_name')->orderBy('last_name')
            ->paginate(25)->withQueryString();

        $levels = ParticipantAccess::query()
            ->where('user_id', $user->id)
            ->whereIn('participant_id', $participants->pluck('id'))
            ->pluck('level', 'participant_id');

        return view('medixa.participants.index', compact('participants', 'levels', 'q'));
    }

    public function create(): View
    {
        return view('medixa.participants.create', ['participant' => new Participant(['status' => 'active', 'id_type' => 'qr_nfc'])]);
    }

    public function store(Request $request, AccessLogger $logger): RedirectResponse
    {
        $data = $this->validated($request);

        $participant = DB::transaction(function () use ($data, $request): Participant {
            $participant = Participant::query()->create($data + [
                'owner_user_id' => $request->user()->id,
                'id_active' => true,
            ]);

            ParticipantAccess::query()->create([
                'participant_id' => $participant->id,
                'user_id' => $request->user()->id,
                'level' => (int) config('medixa.manage_level', 4),
                'granted_by' => $request->user()->id,
            ]);

            return $participant;
        });

        $logger->log($participant, 'participant_created', null, 'portal', $participant->full_name);

        return redirect()->route('medixa.participants.show', $participant)->with('status', 'Participant created.');
    }

    public function show(Request $request, Participant $participant, AccessLogger $logger): View
    {
        $perms = app(SectionPermissions::class);
        $user = $request->user();
        $level = $perms->levelFor($user, $participant);
        abort_if($level === null, 403);

        $participant->load('sections');
        $canManage = $perms->canManage($user, $participant);

        $sections = [];
        foreach ($perms->viewableSections($user, $participant) as $key) {
            $row = $participant->sections->firstWhere('section_key', $key);
            $data = (array) ($row?->data ?? []);
            $actions = $perms->actionsFor($user, $participant, $key);
            $hasData = SectionController::hasData($data);
            $sections[$key] = [
                'def' => (array) config('medixa.sections.'.$key),
                'data' => $data,
                'visible' => $row?->is_visible ?? true,
                'actions' => $actions,
                'has_data' => $hasData,
                // Buttons: Add (create, empty section), Edit (edit, has data), Clear (delete, has data).
                // A files-only section (Documents) lets create keep adding files.
                'can_add' => in_array(SectionPermissions::CREATE, $actions, true)
                    && (! $hasData || (! in_array(SectionPermissions::EDIT, $actions, true) && $this->filesOnly($key))),
                'can_edit' => $hasData && in_array(SectionPermissions::EDIT, $actions, true),
                'can_clear' => $hasData && in_array(SectionPermissions::DELETE, $actions, true),
                'updated_at' => $row?->updated_at,
            ];
        }

        $via = in_array($request->query('via'), ['qr', 'nfc'], true) ? $request->query('via') : 'portal';
        $logger->log($participant, 'view', null, $via);

        return view('medixa.participants.show', [
            'participant' => $participant,
            'level' => $level,
            'levelLabel' => (string) config('medixa.levels.'.$level, 'Level '.$level),
            'canManage' => $canManage,
            'sections' => $sections,
        ]);
    }

    private function filesOnly(string $key): bool
    {
        $fields = (array) config('medixa.sections.'.$key.'.fields', []);

        return $fields !== [] && collect($fields)->every(fn ($f) => ($f['type'] ?? '') === 'files');
    }

    public function edit(Request $request, Participant $participant): View
    {
        $this->authorizeManage($request, $participant);

        return view('medixa.participants.edit', compact('participant'));
    }

    public function update(Request $request, Participant $participant, AccessLogger $logger): RedirectResponse
    {
        $this->authorizeManage($request, $participant);

        $participant->update($this->validated($request));
        $logger->log($participant, 'participant_updated', null, 'portal');

        return redirect()->route('medixa.participants.show', $participant)->with('status', 'Details saved.');
    }

    public function destroy(Request $request, Participant $participant, AccessLogger $logger): RedirectResponse
    {
        $this->authorizeManage($request, $participant);

        $logger->log($participant, 'participant_updated', null, 'portal', 'Archived');
        $participant->delete();

        return redirect()->route('medixa.participants.index')->with('status', $participant->full_name.' archived.');
    }

    private function authorizeManage(Request $request, Participant $participant): void
    {
        abort_unless(app(SectionPermissions::class)->canManage($request->user(), $participant), 403);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:today'],
            'status' => ['required', Rule::in(array_keys((array) config('medixa.statuses')))],
            'id_type' => ['required', Rule::in(array_keys((array) config('medixa.id_types')))],
        ]);
    }
}
