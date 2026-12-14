<?php

namespace App\Http\Controllers\Medixa;

use App\Http\Controllers\Controller;
use App\Mail\Medixa\PatientProfileLinkMail;
use App\Models\Medixa\Patient;
use App\Models\User;
use App\Services\Medixa\AccessLogger;
use App\Services\Medixa\SectionPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * "Send to" on the owner's patient page (owner only): email a link to this patient's profile.
 * To one of the patient's users: the logged-in care link. To any other email address: the public
 * scan link (shows only the sections ticked Public).
 */
class PatientSendController extends Controller
{
    /**
     * The patient's users for the recipient dropdown.
     *
     * @return Collection<int, array{id: int, name: string, email: string, role: ?string}>
     */
    public static function recipients(Patient $patient): Collection
    {
        return $patient->users()->orderBy('users.name')->get(['users.id', 'users.name', 'users.email', 'users.care_role'])
            ->map(fn (User $user): array => [
                'id' => (int) $user->id,
                'name' => (string) $user->name,
                'email' => (string) $user->email,
                'role' => $user->care_role ? (string) config('medixa.roles.'.$user->care_role, $user->care_role) : null,
            ])->values();
    }

    public function store(Request $request, Patient $patient, AccessLogger $logger): RedirectResponse
    {
        abort_unless(app(SectionPermissions::class)->canManage($request->user(), $patient), 403);

        $back = route('medixa.patients.show', $patient).'#send';

        $validator = Validator::make($request->all(), [
            'user_id' => [
                'nullable', 'integer', 'required_without:email', 'prohibits:email',
                Rule::exists('medixa_patient_user', 'user_id')->where('patient_id', $patient->id),
            ],
            'email' => ['nullable', 'email', 'max:255', 'required_without:user_id'],
            'message' => ['nullable', 'string', 'max:1000'],
        ], [
            'user_id.exists' => 'Pick one of the users who can open this patient.',
            'user_id.required_without' => 'Pick a user or type an email address.',
            'email.required_without' => 'Pick a user or type an email address.',
            'user_id.prohibits' => 'Pick a user or type an email address, not both.',
        ]);

        if ($validator->fails()) {
            return redirect()->to($back)->withErrors($validator, 'send')->withInput();
        }

        $data = $validator->validated();
        $note = isset($data['message']) ? trim((string) $data['message']) : '';
        $note = $note === '' ? null : $note;
        $sender = (string) $request->user()->name;

        if (! empty($data['user_id'])) {
            $user = $patient->users()->whereKey((int) $data['user_id'])->firstOrFail();
            $to = (string) $user->email;
            $mail = new PatientProfileLinkMail($patient, $sender, route('medixa.patients.show', $patient), false, (string) $user->name, $note);
            $label = "{$user->name} ({$to})";
            $kind = 'care link';
        } else {
            $to = (string) $data['email'];
            $mail = new PatientProfileLinkMail($patient, $sender, $patient->qrLink(), true, null, $note);
            $label = $to;
            $kind = 'public link';
        }

        // Other Medixa mails are sent straight away (none implement ShouldQueue); this one matches them.
        Mail::to($to)->send($mail);

        $logger->log($patient, 'profile_sent', null, 'web', "Profile link sent to {$label} ({$kind})");

        return redirect()->to($back)->with('status', "Profile link sent to {$label}.");
    }
}
