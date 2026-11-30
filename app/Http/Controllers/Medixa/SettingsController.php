<?php

namespace App\Http\Controllers\Medixa;

use App\Http\Controllers\Controller;
use App\Models\Medixa\Participant;
use App\Models\Medixa\ParticipantAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** The signed-in user's own profile, password and access overview. */
class SettingsController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();

        $grants = ParticipantAccess::query()
            ->where('user_id', $user->id)
            ->get()
            ->keyBy('participant_id');

        $participants = Participant::query()
            ->whereIn('id', $grants->keys())
            ->orderBy('first_name')->orderBy('last_name')
            ->get()
            ->map(fn (Participant $p): array => [
                'participant' => $p,
                'level' => (int) $grants[$p->id]->level,
                'label' => config('medixa.levels.'.(int) $grants[$p->id]->level, 'Level '.$grants[$p->id]->level),
            ]);

        return view('medixa.settings.index', ['user' => $user, 'access' => $participants]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ]);

        $user->fill($data)->save();

        return redirect()->route('medixa.settings')->with('status', 'Profile updated.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $request->user()->forceFill(['password' => Hash::make($data['password'])])->save();

        return redirect()->route('medixa.settings')->with('status', 'Password changed.');
    }
}
