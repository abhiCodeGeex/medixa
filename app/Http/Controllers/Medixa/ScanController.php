<?php

namespace App\Http\Controllers\Medixa;

use App\Events\Medixa\EmergencyAccessed;
use App\Events\Medixa\PatientScanned;
use App\Http\Controllers\Controller;
use App\Models\Medixa\Patient;
use App\Services\Medixa\AccessLogger;
use App\Services\Medixa\SectionPermissions;
use App\Services\Medixa\SectionPresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

/** Public scan page behind every QR card / NFC tag: /m/{token}. */
class ScanController extends Controller
{
    public function show(Request $request, string $token): Response
    {
        $patient = Patient::query()->where('scan_token', $token)->first();

        if (! $patient || ! $patient->id_active) {
            return $this->noStore(response()->view('medixa.scan.inactive', [
                'known' => (bool) $patient,
            ], 404));
        }

        $method = $request->query('t') === 'nfc' ? 'nfc' : 'qr';
        $perms = app(SectionPermissions::class);
        $logger = app(AccessLogger::class);
        $user = $request->user();

        if ($user && $perms->hasAccess($user, $patient)) {
            $logger->log($patient, 'scan', null, $method);
            PatientScanned::dispatch($patient, $user, $method);

            $target = Route::has('medixa.patients.show')
                ? route('medixa.patients.show', ['patient' => $patient->id, 'via' => $method])
                : url('/care/patients/'.$patient->id.'?via='.$method);

            return $this->noStore(redirect()->to($target));
        }

        // Scan-page PIN (PatientPinController): nothing about the patient until it is entered.
        if (! PatientPinController::unlocked($request, $patient)) {
            return $this->noStore(response()->view('medixa.scan.pin', ['token' => $token]));
        }

        $public = (bool) config('medixa.public_emergency_view', true);
        $cards = $public ? $this->publicCards($patient) : [];

        if ($public) {
            $logger->log($patient, 'emergency_view', null, $method, $user ? 'Logged-in user without access' : null);
            EmergencyAccessed::dispatch($patient, 'view', $method);
        }

        if ($user) {
            return $this->noStore(response()->view('medixa.scan.forbidden', [
                'patient' => $patient,
                'public' => $public,
                'cards' => $cards,
            ], 403));
        }

        // After logging in, bring the user back to this scan URL.
        $request->session()->put('url.intended', $request->fullUrl());

        return $this->noStore(response()->view('medixa.scan.show', [
            'patient' => $patient,
            'public' => $public,
            'cards' => $cards,
        ]));
    }

    /**
     * Public "Alert carers" from the emergency view: optional message + location. Only while the
     * ID is active and the public view is on. One alert per token per cooldown period.
     */
    public function alert(Request $request, string $token): Response
    {
        $patient = Patient::query()->where('scan_token', $token)->first();

        abort_if(! $patient || ! $patient->id_active || ! config('medixa.public_emergency_view', true), 404);

        if (! PatientPinController::unlocked($request, $patient)) {
            return $this->noStore(redirect()->route('medixa.scan.show', $token));
        }

        $data = $request->validate([
            'message' => ['nullable', 'string', 'max:500'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            't' => ['nullable', 'in:qr,nfc'],
        ]);

        $method = ($data['t'] ?? null) === 'nfc' ? 'nfc' : 'qr';
        $minutes = max(1, (int) config('medixa.public_alert_cooldown_minutes', 5));

        if (! Cache::add('medixa:public-alert:'.$patient->id, 1, now()->addMinutes($minutes))) {
            return $this->noStore(response()->view('medixa.scan.alerted', [
                'patient' => $patient,
                'recent' => true,
                'minutes' => $minutes,
            ], 429));
        }

        $message = filled($data['message'] ?? null) ? trim((string) $data['message']) : null;
        $latitude = isset($data['latitude']) ? (float) $data['latitude'] : null;
        $longitude = isset($data['longitude']) ? (float) $data['longitude'] : null;

        app(AccessLogger::class)->log($patient, 'emergency_alert', null, $method,
            trim(($message ?? 'No message').($latitude !== null ? ' | location shared' : '')));

        EmergencyAccessed::dispatch($patient, 'alert', $method, $message, $latitude, $longitude);

        return $this->noStore(response()->view('medixa.scan.alerted', [
            'patient' => $patient,
            'recent' => false,
            'minutes' => $minutes,
        ]));
    }

    /**
     * Filled-in fields and list items of the sections that are shown and ticked Public, alert
     * sections (Red Alerts, High Risk) first. Alert sections with nothing recorded are left out.
     *
     * @return list<array<string, mixed>> see SectionPresenter::card()
     */
    private function publicCards(Patient $patient): array
    {
        $patient->load('sections');
        $keys = SectionPresenter::alertsFirst(app(SectionPermissions::class)->publicSections($patient));
        $cards = [];

        foreach ($keys as $key) {
            $card = SectionPresenter::card($key, $patient->sections->firstWhere('section_key', $key)?->data);
            if ($card['tone'] !== null && $card['fields'] === [] && $card['items'] === []) {
                continue;
            }
            $cards[] = $card;
        }

        return $cards;
    }

    private function noStore(Response $response): Response
    {
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}
