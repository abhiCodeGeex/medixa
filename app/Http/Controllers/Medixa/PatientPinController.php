<?php

namespace App\Http\Controllers\Medixa;

use App\Http\Controllers\Controller;
use App\Models\Medixa\Patient;
use App\Services\Medixa\AccessLogger;
use App\Services\Medixa\SectionPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Scan-page PIN. The owner can require a 4-8 digit PIN before the public scan page (/m/{token})
 * shows anything about the patient. A correct PIN unlocks that patient for 12 hours in the
 * visitor's session; changing the PIN (or turning it off and on with a new one) ends those unlocks.
 */
class PatientPinController extends Controller
{
    public const UNLOCK_HOURS = 12;

    public const MAX_ATTEMPTS = 5;

    public function edit(Request $request, Patient $patient): View
    {
        $this->authorizeOwner($request, $patient);

        return view('medixa.patients.pin', ['patient' => $patient]);
    }

    public function update(Request $request, Patient $patient, AccessLogger $logger): RedirectResponse
    {
        $this->authorizeOwner($request, $patient);

        $data = $request->validate([
            'enabled' => ['nullable', 'boolean'],
            'pin' => ['nullable', 'string', 'regex:/^[0-9]{4,8}$/', 'confirmed'],
        ], [
            'pin.regex' => 'The PIN must be 4 to 8 digits.',
        ]);

        $enabled = (bool) ($data['enabled'] ?? false);
        $pin = $data['pin'] ?? null;

        if ($enabled && $pin === null && blank($patient->scan_pin)) {
            throw ValidationException::withMessages(['pin' => 'Choose a PIN to turn the scan-page PIN on.']);
        }

        if ($pin !== null) {
            $patient->scan_pin = Hash::make($pin);
        }
        $patient->scan_pin_enabled = $enabled;
        $patient->save();

        $logger->log($patient, 'patient_updated', null, 'portal',
            'Scan PIN '.($enabled ? 'on' : 'off').($pin !== null ? ', PIN changed' : ''));

        $status = match (true) {
            ! $enabled => 'Scan-page PIN is off. Anyone who scans the ID sees the public information.',
            $pin !== null => 'PIN saved. The scan page now asks for it.',
            default => 'Scan-page PIN is on.',
        };

        return redirect()->route('medixa.patients.pin.edit', $patient)->with('status', $status);
    }

    /** POST /m/{token}/pin - a visitor enters the PIN on the scan page. */
    public function unlock(Request $request, string $token): Response
    {
        $patient = Patient::query()->where('scan_token', $token)->first();
        abort_if(! $patient || ! $patient->id_active, 404);

        if (! self::required($patient)) {
            return redirect()->route('medixa.scan.show', $token);
        }

        $key = 'medixa-scan-pin:'.sha1($token.'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($key);

            return redirect()->route('medixa.scan.show', $token)
                ->withErrors(['pin' => 'Too many attempts. Try again in '.$seconds.' seconds.'])
                ->withHeaders(['Retry-After' => $seconds]);
        }
        RateLimiter::hit($key, 60);

        $pin = (string) $request->input('pin', '');
        if (! preg_match('/^[0-9]{4,8}$/', $pin) || ! Hash::check($pin, (string) $patient->scan_pin)) {
            return redirect()->route('medixa.scan.show', $token)->withErrors(['pin' => 'That PIN is not right.']);
        }

        RateLimiter::clear($key);
        $request->session()->put(self::sessionKey($patient), self::fingerprint($patient).'|'.now()->addHours(self::UNLOCK_HOURS)->getTimestamp());

        return redirect()->route('medixa.scan.show', $token);
    }

    /** The scan page must ask for the PIN (it is on and one is stored). */
    public static function required(Patient $patient): bool
    {
        return (bool) $patient->scan_pin_enabled && filled($patient->scan_pin);
    }

    /** The scan page may show the patient's information to this visitor. */
    public static function unlocked(Request $request, Patient $patient): bool
    {
        if (! self::required($patient)) {
            return true;
        }
        if (! $request->hasSession()) {
            return false;
        }

        $value = (string) $request->session()->get(self::sessionKey($patient), '');
        [$fingerprint, $expires] = array_pad(explode('|', $value, 2), 2, '0');

        return $fingerprint !== ''
            && hash_equals(self::fingerprint($patient), $fingerprint)
            && (int) $expires > now()->getTimestamp();
    }

    /** Session key for a patient's unlock: "{fingerprint}|{expiry timestamp}". */
    private static function sessionKey(Patient $patient): string
    {
        return 'scan_pin_ok.'.$patient->id;
    }

    /** Changes whenever the PIN hash changes, so a new PIN ends earlier unlocks. */
    private static function fingerprint(Patient $patient): string
    {
        return substr(hash_hmac('sha256', (string) $patient->scan_pin, (string) config('app.key')), 0, 32);
    }

    private function authorizeOwner(Request $request, Patient $patient): void
    {
        abort_unless(app(SectionPermissions::class)->isOwner($request->user(), $patient), 403);
    }
}
