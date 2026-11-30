<?php

namespace App\Http\Controllers\Api\V1;

use App\Events\Medixa\CareNoteAdded;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Medixa\CareNoteController as WebCareNoteController;
use App\Http\Resources\Medixa\CareNoteResource;
use App\Models\Medixa\CareNote;
use App\Models\Medixa\Participant;
use App\Services\Medixa\AccessLogger;
use App\Services\Medixa\SectionPermissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/** Care notes of a participant: view permission on 'care_notes' reads, create permission adds. */
class CareNoteController extends Controller
{
    public function __construct(private readonly SectionPermissions $perms) {}

    public function index(Request $request, Participant $participant): AnonymousResourceCollection
    {
        abort_unless($this->perms->canView($request->user(), $participant, 'care_notes'), 403, 'You may not view care notes for this participant.');

        $notes = $participant->careNotes()->with('author')->latest()->latest('id')
            ->paginate(min(100, max(1, $request->integer('per_page', 30))));

        return CareNoteResource::collection($notes)->additional([
            'can_create' => $this->perms->canCreate($request->user(), $participant, 'care_notes'),
            'categories' => self::categories(),
        ]);
    }

    public function store(Request $request, Participant $participant, AccessLogger $logger): JsonResponse
    {
        abort_unless($this->perms->canCreate($request->user(), $participant, 'care_notes'), 403, 'You may not add care notes for this participant.');

        $categories = self::categories();
        $data = $request->validate([
            'category' => ['required', Rule::in(array_keys($categories))],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $note = CareNote::query()->create([
            'participant_id' => $participant->id,
            'user_id' => $request->user()->id,
            'category' => $data['category'],
            'body' => $data['body'],
        ]);

        $logger->log($participant, 'care_note_added', 'care_notes', 'app', ($categories[$data['category']] ?? $data['category']).' note');
        CareNoteAdded::dispatch($note);

        return (new CareNoteResource($note->load('author')))->response()->setStatusCode(201);
    }

    /** @return array<string, string> */
    public static function categories(): array
    {
        return defined(WebCareNoteController::class.'::CATEGORIES')
            ? WebCareNoteController::CATEGORIES
            : ['general' => 'General'];
    }
}
