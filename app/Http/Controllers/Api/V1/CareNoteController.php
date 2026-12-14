<?php

namespace App\Http\Controllers\Api\V1;

use App\Events\Medixa\CareNoteAdded;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Medixa\CareNoteController as WebCareNoteController;
use App\Http\Resources\Medixa\CareNoteResource;
use App\Models\Medixa\CareNote;
use App\Models\Medixa\Patient;
use App\Services\Medixa\AccessLogger;
use App\Services\Medixa\SectionPermissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/** Care notes of a patient: everyone with access reads and adds. */
class CareNoteController extends Controller
{
    public function __construct(private readonly SectionPermissions $perms) {}

    public function index(Request $request, Patient $patient): AnonymousResourceCollection
    {
        abort_unless($this->perms->canReadNotes($request->user(), $patient), 403, 'You do not have access to this patient.');

        $notes = $patient->careNotes()->with('author')->latest()->latest('id')
            ->paginate(min(100, max(1, $request->integer('per_page', 30))));

        return CareNoteResource::collection($notes)->additional([
            'can_create' => $this->perms->canAddNotes($request->user(), $patient),
            'categories' => self::categories(),
        ]);
    }

    public function store(Request $request, Patient $patient, AccessLogger $logger): JsonResponse
    {
        abort_unless($this->perms->canAddNotes($request->user(), $patient), 403, 'You do not have access to this patient.');

        $categories = self::categories();
        $data = $request->validate([
            'category' => ['required', Rule::in(array_keys($categories))],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $note = CareNote::query()->create([
            'patient_id' => $patient->id,
            'user_id' => $request->user()->id,
            'category' => $data['category'],
            'body' => $data['body'],
        ]);

        $logger->log($patient, 'care_note_added', null, 'app', ($categories[$data['category']] ?? $data['category']).' note');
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
