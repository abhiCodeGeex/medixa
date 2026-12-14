<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Medixa\PatientDetailResource;
use App\Http\Resources\Medixa\PatientResource;
use App\Models\Medixa\Patient;
use App\Services\Medixa\AccessLogger;
use App\Services\Medixa\SectionPermissions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class PatientController extends Controller
{
    public function __construct(private readonly SectionPermissions $perms) {}

    /** Patients the user can open (owner: their own; user: assigned). ?q= searches first / last name. */
    public function index(Request $request): AnonymousResourceCollection
    {
        $q = trim((string) $request->query('q', ''));

        $patients = Patient::query()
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

        return PatientResource::collection($patients);
    }

    public function show(Request $request, Patient $patient, AccessLogger $logger): PatientDetailResource
    {
        $this->authorizeAccess($request, $patient);

        $logger->log($patient, 'view', null, 'app');

        return new PatientDetailResource($patient->refresh());
    }

    /** The patient photo for token-authenticated clients (anyone with access). */
    public function photo(Request $request, Patient $patient): Response
    {
        $this->authorizeAccess($request, $patient);

        $path = $patient->photo_path;
        abort_if(! $path || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function authorizeAccess(Request $request, Patient $patient): void
    {
        abort_unless($this->perms->hasAccess($request->user(), $patient), 403, 'You do not have access to this patient.');
    }
}
