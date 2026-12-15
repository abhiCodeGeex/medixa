<?php

namespace App\Http\Controllers\Medixa;

use App\Http\Controllers\Controller;
use App\Models\Medixa\Patient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** The signed-in person's own profile, password and account overview. */
class SettingsController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();

        $patients = Patient::query()->accessibleBy($user)
            // Owners see how many users each patient has (their role is always Owner, so not shown).
            ->when($user->isCareOwner(), fn ($q) => $q->withCount('users'))
            ->orderBy('first_name')->orderBy('last_name')
            ->get();

        return view('medixa.settings.index', [
            'user' => $user,
            'patients' => $patients,
            'owner' => $user->isCareUser() ? $user->careOwner : null,
        ]);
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
