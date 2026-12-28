<?php

namespace App\Services\Mavira;

use App\Models\Mavira\AlertSubscription;
use App\Models\Mavira\CareNote;
use App\Models\Mavira\Patient;
use App\Models\User;
use App\Notifications\Mavira\PatientAlert;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

/**
 * Sends patient alerts (scan, emergency view, "alert carers", incident note) to the people with
 * access who want them: database notification always, email if via_email, Web Push if via_push.
 *
 * Without a subscription row a person gets defaults(): the owner and Family users get emergency +
 * incident alerts by email and push; nobody gets scan alerts by default.
 * The user who caused the event is never alerted about their own action.
 */
class AlertDispatcher
{
    public const TYPES = ['scan', 'emergency_view', 'emergency_alert', 'incident_note'];

    /** Subscription flag that turns each alert type on. */
    public const FLAG_FOR = [
        'scan' => 'on_scan',
        'emergency_view' => 'on_emergency',
        'emergency_alert' => 'on_emergency',
        'incident_note' => 'on_incident_note',
    ];

    public const SETTINGS = ['on_scan', 'on_emergency', 'on_incident_note', 'via_email', 'via_push'];

    /** Emergency-view alerts are sent at most once per patient per this many minutes. */
    public const EMERGENCY_VIEW_THROTTLE_MINUTES = 10;

    public function __construct(
        private readonly SectionPermissions $perms,
        private readonly PushSender $push,
    ) {}

    /** Settings a person gets on a patient when they have no subscription row. $role: owner | family | carer | doctor. */
    public static function defaults(?string $role): array
    {
        $wants = in_array($role, [SectionPermissions::OWNER, 'family'], true);

        return [
            'on_scan' => false,
            'on_emergency' => $wants,
            'on_incident_note' => $wants,
            'via_email' => $wants,
            'via_push' => $wants,
        ];
    }

    /** Effective settings of a person on a patient (subscription row, else defaults). */
    public function settingsFor(User $user, Patient $patient, ?AlertSubscription $subscription = null): array
    {
        $subscription ??= AlertSubscription::query()
            ->where('patient_id', $patient->id)->where('user_id', $user->id)->first();

        if ($subscription) {
            return array_map('boolval', $subscription->only(self::SETTINGS));
        }

        return self::defaults($this->perms->roleFor($user, $patient));
    }

    // ------------------------------------------------------------------ events

    public function scanned(Patient $patient, ?User $actor, string $method = 'qr'): int
    {
        $who = $actor?->name ?: 'Someone';
        $how = match ($method) {
            'nfc' => 'NFC tap',
            'app' => 'the Mavira Health app',
            default => 'QR code',
        };

        return $this->send(
            $patient, 'scan',
            "{$who} scanned {$patient->full_name}'s ID",
            'Scanned by '.$how.' at '.now()->format('j M Y g:ia').'.',
            $actor,
        );
    }

    public function emergencyViewed(Patient $patient, string $method = 'qr'): int
    {
        // One alert per patient per 10 minutes, however often the page is opened.
        $key = 'mavira:alerts:emergency_view:'.$patient->id;
        if (! Cache::add($key, 1, now()->addMinutes(self::EMERGENCY_VIEW_THROTTLE_MINUTES))) {
            return 0;
        }

        return $this->send(
            $patient, 'emergency_view',
            "Someone opened {$patient->first_name}'s emergency information",
            'The public emergency view was opened ('.($method === 'nfc' ? 'NFC tap' : 'QR scan').') at '.now()->format('j M Y g:ia').'.',
            null,
        );
    }

    public function emergencyAlert(Patient $patient, ?string $message, ?float $latitude, ?float $longitude): int
    {
        $mapUrl = ($latitude !== null && $longitude !== null)
            ? 'https://www.google.com/maps?q='.round($latitude, 6).','.round($longitude, 6)
            : null;

        $lines = [
            filled($message) ? 'Message: '.trim((string) $message) : 'No message was left.',
            $mapUrl ? 'Location: '.$mapUrl : 'Location was not shared.',
            'Sent '.now()->format('j M Y g:ia').'.',
        ];

        return $this->send(
            $patient, 'emergency_alert',
            "URGENT: a responder needs {$patient->full_name}'s carers",
            implode("\n", $lines),
            null,
            ['map_url' => $mapUrl],
        );
    }

    public function incidentNote(CareNote $note): int
    {
        if (! in_array($note->category, (array) config('mavira.alert_note_categories', ['incident']), true)) {
            return 0;
        }

        $patient = $note->patient;
        if (! $patient) {
            return 0;
        }

        $author = $note->author;

        return $this->send(
            $patient, 'incident_note',
            ($author?->name ?: 'Someone')." logged an incident for {$patient->full_name}",
            'Category: '.ucfirst((string) $note->category).'. Log in to read the note.',
            $author,
        );
    }

    // ------------------------------------------------------------------ sending

    /**
     * People with access to the patient: the owner and the owner's users assigned to it.
     *
     * @return array<int, User> keyed by user id
     */
    public function usersWithAccess(Patient $patient): array
    {
        return User::query()
            ->whereNull('care_disabled_at')
            ->where(fn ($q) => $q->where('id', $patient->owner_user_id)
                ->orWhere(fn ($u) => $u->where('care_account', User::CARE_USER)
                    ->where('owner_id', $patient->owner_user_id)
                    ->whereExists(fn ($e) => $e->from('mavira_patient_user')
                        ->whereColumn('mavira_patient_user.user_id', 'users.id')
                        ->where('mavira_patient_user.patient_id', $patient->id))))
            ->get()->keyBy('id')->all();
    }

    /** @return int number of users alerted */
    public function send(Patient $patient, string $type, string $title, string $body, ?User $actor, array $extra = []): int
    {
        $flag = self::FLAG_FOR[$type];
        $subscriptions = AlertSubscription::query()->where('patient_id', $patient->id)->get()->keyBy('user_id');
        $url = Route::has('mavira.patients.show')
            ? route('mavira.patients.show', $patient->id)
            : url('/care/patients/'.$patient->id);

        $count = 0;
        foreach ($this->usersWithAccess($patient) as $user) {
            if ($actor && (int) $actor->id === (int) $user->id) {
                continue; // never alert people about their own action
            }

            $settings = $this->settingsFor($user, $patient, $subscriptions->get($user->id));
            if (! ($settings[$flag] ?? false)) {
                continue;
            }

            try {
                $user->notify(new PatientAlert($type, $title, $body, (int) $patient->id, $url, (bool) $settings['via_email'], $extra));
            } catch (\Throwable $e) {
                Log::warning('Mavira Health alert notification failed', ['user' => $user->id, 'type' => $type, 'error' => $e->getMessage()]);
            }

            if ($settings['via_push']) {
                try {
                    $this->push->sendToUser(
                        $user,
                        $title,
                        mb_substr(str_replace("\n", ' ', $body), 0, 180),
                        $url,
                        'mavira-'.$type.'-'.$patient->id,
                    );
                } catch (\Throwable $e) {
                    Log::warning('Mavira Health alert push failed', ['user' => $user->id, 'type' => $type, 'error' => $e->getMessage()]);
                }
            }

            $count++;
        }

        return $count;
    }
}
