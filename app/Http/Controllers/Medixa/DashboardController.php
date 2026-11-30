<?php

namespace App\Http\Controllers\Medixa;

use App\Http\Controllers\Controller;
use App\Models\Medixa\CareNote;
use App\Models\Medixa\Participant;
use App\Services\Medixa\SectionPermissions;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Care app home: greeting, stats and the participants the user can access. */
class DashboardController extends Controller
{
    public function __invoke(Request $request, SectionPermissions $perms): View
    {
        $user = $request->user();
        $search = trim((string) $request->query('q', ''));

        $accessible = Participant::query()->accessibleBy($user);

        $participantCount = (clone $accessible)->count();
        $activeIds = (clone $accessible)->where('id_active', true)->where('status', '!=', 'inactive')->count();

        $noteParticipantIds = (clone $accessible)->get()
            ->filter(fn (Participant $p): bool => $perms->canView($user, $p, 'care_notes'))
            ->modelKeys();
        $notesToday = $noteParticipantIds === [] ? 0 : CareNote::query()
            ->whereIn('participant_id', $noteParticipantIds)
            ->where('created_at', '>=', now()->startOfDay())
            ->count();

        $participants = (clone $accessible)
            ->when($search !== '', function ($query) use ($search): void {
                // Every word must match the first or last name ("jane smi" finds Jane Smith).
                foreach (preg_split('/\s+/', $search) as $word) {
                    $like = '%'.$word.'%';
                    $query->where(fn ($q) => $q->where('first_name', 'like', $like)->orWhere('last_name', 'like', $like));
                }
            })
            ->orderByRaw('last_accessed_at IS NULL')
            ->orderByDesc('last_accessed_at')
            ->orderBy('first_name')
            ->limit(10)
            ->get();

        $hour = (int) now()->format('G');
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');

        return view('medixa.dashboard.index', [
            'greeting' => $greeting,
            'firstName' => Str::before(trim((string) $user->name), ' ') ?: $user->name,
            'participantCount' => $participantCount,
            'activeIds' => $activeIds,
            'notesToday' => $notesToday,
            'participants' => $participants,
            'search' => $search,
        ]);
    }
}
