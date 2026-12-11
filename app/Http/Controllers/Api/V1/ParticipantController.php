<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Medixa\ParticipantDetailResource;
use App\Http\Resources\Medixa\ParticipantResource;
use App\Models\Medixa\Participant;
use App\Services\Medixa\AccessLogger;
use App\Services\Medixa\SectionPermissions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class ParticipantController extends Controller
{
    public function __construct(private readonly SectionPermissions $perms) {}

    /** Patients the user can open (owner: their own; user: assigned). ?q= searches first / last name. */
    public function index(Request $request): AnonymousResourceCollection
    {
        $q = trim((string) $request->query('q', ''));

        $participants = Participant::query()
            ->accessibleBy($request->user())
            ->when($q !== '', function (Builder $query) use ($q): void {
                foreach (preg_split('/\s+/', $q) ?: [] as $word) {
                    $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $word).'%';
                    $query->where(fn (Builder $w) => $w->where('first_name', 'like', $like)->orWhere('last_name', 'like', $like));
                }
            })
            ->orderBy('first_name')->orderBy('last_name')->orderBy('id')
            ->paginate(min(100, max(1, $request->integer('per_page', 50))))
            ->withQueryString();

        return ParticipantResource::collection($participants);
    }

    public function show(Request $request, Participant $participant, AccessLogger $logger): ParticipantDetailResource
    {
        $this->authorizeAccess($request, $participant);

        $logger->log($participant, 'view', null, 'app');

        return new ParticipantDetailResource($participant->refresh());
    }

    /** The patient photo for token-authenticated clients (anyone with access). */
    public function photo(Request $request, Participant $participant): Response
    {
        $this->authorizeAccess($request, $participant);

        $path = $participant->photo_path;
        abort_if(! $path || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function authorizeAccess(Request $request, Participant $participant): void
    {
        abort_unless($this->perms->hasAccess($request->user(), $participant), 403, 'You do not have access to this patient.');
    }
}
