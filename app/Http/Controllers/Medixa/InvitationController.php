<?php

namespace App\Http\Controllers\Medixa;

use App\Http\Controllers\Controller;
use App\Models\Medixa\Invitation;
use App\Services\Medixa\AccessLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Accepting an invitation (owner made by the admin, or user made by an owner): the person sets
 * their name and password, is logged in and sees their patients. Following the emailed link
 * proves the email address.
 */
class InvitationController extends Controller
{
    public function show(Request $request, string $token): View|Response
    {
        [$invitation, $problem] = $this->find($token);
        if ($problem) {
            return $problem;
        }

        $user = $request->user();

        return view('medixa.access.invitation', [
            'invitation' => $invitation,
            'account' => $invitation->user,
            'roleLabel' => $invitation->user?->careRoleLabel(),
            'ownerName' => $invitation->owner?->name,
            'user' => $user,
            'otherAccount' => $user !== null && (int) $user->id !== (int) $invitation->user_id,
        ]);
    }

    public function accept(Request $request, string $token): RedirectResponse|Response
    {
        [$invitation, $problem] = $this->find($token);
        if ($problem) {
            return $problem;
        }

        if ($request->user() && (int) $request->user()->id !== (int) $invitation->user_id) {
            abort(403, "This invitation was sent to {$invitation->email}. Log out first to accept it.");
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $account = $invitation->user;
        $account->forceFill([
            'name' => trim($data['name']),
            'password' => Hash::make($data['password']),
            'email_verified_at' => $account->email_verified_at ?? now(),
        ])->save();
        $invitation->update(['accepted_at' => now()]);

        app(AccessLogger::class)->log(null, 'invite_accepted', null, 'web', "{$account->email} accepted the {$invitation->kind} invitation");

        Auth::login($account);
        $request->session()->regenerate();

        return $invitation->kind === Invitation::KIND_USER
            ? redirect()->route('medixa.participants.index')->with('status', 'Welcome! These are the patients assigned to you.')
            : redirect()->route('medixa.dashboard')->with('status', 'Welcome! Your owner account is ready.');
    }

    /** @return array{0: ?Invitation, 1: ?Response} */
    private function find(string $token): array
    {
        $invitation = Invitation::query()->with(['user', 'owner', 'inviter'])->where('token', $token)->first();

        if (! $invitation || $invitation->kind === null || ! $invitation->user) {
            return [null, response()->view('medixa.access.invitation-invalid', [
                'heading' => 'Invitation not found',
                'message' => 'This invitation link is not valid. It may have been cancelled or replaced by a newer email. Ask the person who invited you to send it again.',
            ], 404)];
        }

        if ($invitation->accepted_at !== null) {
            return [null, response()->view('medixa.access.invitation-invalid', [
                'heading' => 'Invitation already used',
                'message' => 'This invitation has already been accepted. Log in with your email and password.',
            ], 410)];
        }

        if (! $invitation->isPending()) {
            return [null, response()->view('medixa.access.invitation-invalid', [
                'heading' => 'Invitation expired',
                'message' => 'This invitation has expired. Ask the person who invited you to send it again.',
            ], 410)];
        }

        return [$invitation, null];
    }
}
