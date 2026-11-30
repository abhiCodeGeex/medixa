<?php

namespace App\Services\Medixa;

use App\Models\Medixa\AlertSubscription;
use App\Models\Medixa\CareNote;
use App\Models\Medixa\OrganisationMember;
use App\Models\Medixa\Participant;
use App\Models\Medixa\ParticipantAccess;
use App\Models\User;
use App\Notifications\Medixa\ParticipantAlert;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

/**
 * Sends participant alerts (scan, emergency view, "alert carers", incident note) to the users with
 * access who want them: database notification always, email if via_email, Web Push if via_push.
 *
 * Without a subscription row a user gets defaults(): managers (level 4) and family (level 1)
 * get emergency + incident alerts by email and push; nobody gets scan alerts by default.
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

    /** Emergency-view alerts are sent at most once per participant per this many minutes. */
    public const EMERGENCY_VIEW_THROTTLE_MINUTES = 10;

    public function __construct(
        private readonly SectionPermissions $perms,
        private readonly PushSender $push,
    ) {}

    /** Settings a user gets on a participant when they have no subscription row. */
    public static function defaults(?int $level): array
    {
        $wants = in_array($level, [1, (int) config('medixa.manage_level', 4)], true);

        return [
            'on_scan' => false,
            'on_emergency' => $wants,
            'on_incident_note' => $wants,
            'via_email' => $wants,
            'via_push' => $wants,
        ];
    }

    /** Effective settings of a user on a participant (subscription row, else defaults). */
    public function settingsFor(User $user, Participant $participant, ?AlertSubscription $subscription = null): array
    {
        $subscription ??= AlertSubscription::query()
            ->where('participant_id', $participant->id)->where('user_id', $user->id)->first();

        if ($subscription) {
            return array_map('boolval', $subscription->only(self::SETTINGS));
        }

        return self::defaults($this->perms->levelFor($user, $participant));
    }

    // ------------------------------------------------------------------ events

    public function scanned(Participant $participant, ?User $actor, string $method = 'qr'): int
    {
        $who = $actor?->name ?: 'Someone';
        $how = match ($method) {
            'nfc' => 'NFC tap',
            'app' => 'the Medixa app',
            default => 'QR code',
        };

        return $this->send(
            $participant, 'scan',
            "{$who} scanned {$participant->full_name}'s ID",
            'Scanned by '.$how.' at '.now()->format('j M Y g:ia').'.',
            $actor,
        );
    }

    public function emergencyViewed(Participant $participant, string $method = 'qr'): int
    {
        // One alert per participant per 10 minutes, however often the page is opened.
        $key = 'medixa:alerts:emergency_view:'.$participant->id;
        if (! Cache::add($key, 1, now()->addMinutes(self::EMERGENCY_VIEW_THROTTLE_MINUTES))) {
            return 0;
        }

        return $this->send(
            $participant, 'emergency_view',
            "Someone opened {$participant->first_name}'s emergency information",
            'The public emergency view was opened ('.($method === 'nfc' ? 'NFC tap' : 'QR scan').') at '.now()->format('j M Y g:ia').'.',
            null,
        );
    }

    public function emergencyAlert(Participant $participant, ?string $message, ?float $latitude, ?float $longitude): int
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
            $participant, 'emergency_alert',
            "URGENT: a responder needs {$participant->full_name}'s carers",
            implode("\n", $lines),
            null,
            ['map_url' => $mapUrl],
        );
    }

    public function incidentNote(CareNote $note): int
    {
        if (! in_array($note->category, (array) config('medixa.alert_note_categories', ['incident']), true)) {
            return 0;
        }

        $participant = $note->participant;
        if (! $participant) {
            return 0;
        }

        $author = $note->author;

        return $this->send(
            $participant, 'incident_note',
            ($author?->name ?: 'Someone')." logged an incident for {$participant->full_name}",
            'Category: '.ucfirst((string) $note->category).'. Log in to read the note.',
            $author,
        );
    }

    // ------------------------------------------------------------------ sending

    /**
     * Users with access to the participant (direct grant or organisation membership).
     *
     * @return array<int, User> keyed by user id
     */
    public function usersWithAccess(Participant $participant): array
    {
        $ids = ParticipantAccess::query()->where('participant_id', $participant->id)->pluck('user_id');

        if ($participant->organisation_id) {
            $ids = $ids->merge(OrganisationMember::query()->where('organisation_id', $participant->organisation_id)->pluck('user_id'));
        }

        return User::query()->whereIn('id', $ids->unique()->all())->get()->keyBy('id')->all();
    }

    /** @return int number of users alerted */
    public function send(Participant $participant, string $type, string $title, string $body, ?User $actor, array $extra = []): int
    {
        $flag = self::FLAG_FOR[$type];
        $subscriptions = AlertSubscription::query()->where('participant_id', $participant->id)->get()->keyBy('user_id');
        $url = Route::has('medixa.participants.show')
            ? route('medixa.participants.show', $participant->id)
            : url('/care/participants/'.$participant->id);

        $count = 0;
        foreach ($this->usersWithAccess($participant) as $user) {
            if ($actor && (int) $actor->id === (int) $user->id) {
                continue; // never alert people about their own action
            }

            $settings = $this->settingsFor($user, $participant, $subscriptions->get($user->id));
            if (! ($settings[$flag] ?? false)) {
                continue;
            }

            try {
                $user->notify(new ParticipantAlert($type, $title, $body, (int) $participant->id, $url, (bool) $settings['via_email'], $extra));
            } catch (\Throwable $e) {
                Log::warning('Medixa alert notification failed', ['user' => $user->id, 'type' => $type, 'error' => $e->getMessage()]);
            }

            if ($settings['via_push']) {
                try {
                    $this->push->sendToUser(
                        $user,
                        $title,
                        mb_substr(str_replace("\n", ' ', $body), 0, 180),
                        $url,
                        'medixa-'.$type.'-'.$participant->id,
                    );
                } catch (\Throwable $e) {
                    Log::warning('Medixa alert push failed', ['user' => $user->id, 'type' => $type, 'error' => $e->getMessage()]);
                }
            }

            $count++;
        }

        return $count;
    }
}
