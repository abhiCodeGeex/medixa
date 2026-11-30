<?php

namespace App\Http\Controllers\Medixa;

use App\Events\Medixa\EmergencyAccessed;
use App\Events\Medixa\ParticipantScanned;
use App\Http\Controllers\Controller;
use App\Models\Medixa\Participant;
use App\Services\Medixa\AccessLogger;
use App\Services\Medixa\SectionPermissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

/** Public scan page behind every QR card / NFC tag: /m/{token}. */
class ScanController extends Controller
{
    public function show(Request $request, string $token): Response
    {
        $participant = Participant::query()->where('scan_token', $token)->first();

        if (! $participant || ! $participant->id_active) {
            return $this->noStore(response()->view('medixa.scan.inactive', [
                'known' => (bool) $participant,
            ], 404));
        }

        $method = $request->query('t') === 'nfc' ? 'nfc' : 'qr';
        $perms = app(SectionPermissions::class);
        $logger = app(AccessLogger::class);
        $user = $request->user();

        if ($user && $perms->hasAccess($user, $participant)) {
            $logger->log($participant, 'scan', null, $method);
            ParticipantScanned::dispatch($participant, $user, $method);

            $target = Route::has('medixa.participants.show')
                ? route('medixa.participants.show', ['participant' => $participant->id, 'via' => $method])
                : url('/care/participants/'.$participant->id.'?via='.$method);

            return $this->noStore(redirect()->to($target));
        }

        $public = (bool) config('medixa.public_emergency_view', true);
        $cards = $public ? $this->emergencyCards($participant) : [];

        if ($public) {
            $logger->log($participant, 'emergency_view', null, $method, $user ? 'Logged-in user without access' : null);
            EmergencyAccessed::dispatch($participant, 'view', $method);
        }

        if ($user) {
            return $this->noStore(response()->view('medixa.scan.forbidden', [
                'participant' => $participant,
                'public' => $public,
                'cards' => $cards,
            ], 403));
        }

        // After logging in, bring the user back to this scan URL.
        $request->session()->put('url.intended', $request->fullUrl());

        return $this->noStore(response()->view('medixa.scan.show', [
            'participant' => $participant,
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
        $participant = Participant::query()->where('scan_token', $token)->first();

        abort_if(! $participant || ! $participant->id_active || ! config('medixa.public_emergency_view', true), 404);

        $data = $request->validate([
            'message' => ['nullable', 'string', 'max:500'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            't' => ['nullable', 'in:qr,nfc'],
        ]);

        $method = ($data['t'] ?? null) === 'nfc' ? 'nfc' : 'qr';
        $minutes = max(1, (int) config('medixa.public_alert_cooldown_minutes', 5));

        if (! Cache::add('medixa:public-alert:'.$participant->id, 1, now()->addMinutes($minutes))) {
            return $this->noStore(response()->view('medixa.scan.alerted', [
                'participant' => $participant,
                'recent' => true,
                'minutes' => $minutes,
            ], 429));
        }

        $message = filled($data['message'] ?? null) ? trim((string) $data['message']) : null;
        $latitude = isset($data['latitude']) ? (float) $data['latitude'] : null;
        $longitude = isset($data['longitude']) ? (float) $data['longitude'] : null;

        app(AccessLogger::class)->log($participant, 'emergency_alert', null, $method,
            trim(($message ?? 'No message').($latitude !== null ? ' | location shared' : '')));

        EmergencyAccessed::dispatch($participant, 'alert', $method, $message, $latitude, $longitude);

        return $this->noStore(response()->view('medixa.scan.alerted', [
            'participant' => $participant,
            'recent' => false,
            'minutes' => $minutes,
        ]));
    }

    /**
     * Filled-in fields of the public emergency sections.
     *
     * @return list<array{label: string, fields: list<array{label: string, value: string}>}>
     */
    private function emergencyCards(Participant $participant): array
    {
        $keys = app(SectionPermissions::class)->emergencySections($participant);
        $rows = $participant->sections()->whereIn('section_key', $keys)->get()->keyBy('section_key');
        $cards = [];

        foreach ($keys as $key) {
            $definition = (array) config('medixa.sections.'.$key, []);
            $data = (array) ($rows->get($key)?->data ?? []);
            $fields = [];

            foreach ((array) ($definition['fields'] ?? []) as $field) {
                $type = $field['type'] ?? 'text';
                $value = $data[$field['name']] ?? null;
                if ($type === 'files' || $value === null || $value === '' || $value === []) {
                    continue;
                }
                if ($type === 'boolean') {
                    $value = filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 'Yes' : 'No';
                }
                $fields[] = [
                    'label' => (string) $field['label'],
                    'value' => is_array($value) ? implode(', ', $value) : (string) $value,
                ];
            }

            $cards[] = ['label' => (string) ($definition['label'] ?? $key), 'fields' => $fields];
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
