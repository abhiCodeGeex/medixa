<?php

namespace App\Http\Controllers\Medixa;

use App\Http\Controllers\Controller;
use App\Models\Medixa\CareNote;
use App\Models\Medixa\Patient;
use App\Services\Medixa\SectionPermissions;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Care app home: greeting, stats and the patients the user can access. */
class DashboardController extends Controller
{
    public function __invoke(Request $request, SectionPermissions $perms): View
    {
        $user = $request->user();
        $search = trim((string) $request->query('q', ''));

        $accessible = Patient::query()->accessibleBy($user);

        $patientCount = (clone $accessible)->count();
        $activeIds = (clone $accessible)->where('id_active', true)->where('status', '!=', 'inactive')->count();

        $notePatientIds = (clone $accessible)->pluck('id')->all();
        $notesToday = $notePatientIds === [] ? 0 : CareNote::query()
            ->whereIn('patient_id', $notePatientIds)
            ->where('created_at', '>=', now()->startOfDay())
            ->count();

        $patients = (clone $accessible)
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
            'patientCount' => $patientCount,
            'activeIds' => $activeIds,
            'notesToday' => $notesToday,
            'patients' => $patients,
            'search' => $search,
        ]);
    }
}
