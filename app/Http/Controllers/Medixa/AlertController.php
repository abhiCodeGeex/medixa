<?php

namespace App\Http\Controllers\Medixa;

use App\Http\Controllers\Controller;
use App\Models\Medixa\AlertSubscription;
use App\Models\Medixa\Participant;
use App\Notifications\Medixa\ParticipantAlert;
use App\Services\Medixa\AlertDispatcher;
use App\Services\Medixa\SectionPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\View;

/** Alerts inbox (database notifications) + per-participant alert preferences. */
class AlertController extends Controller
{
    public function index(Request $request, AlertDispatcher $alerts): View
    {
        $user = $request->user();

        $notifications = $user->notifications()
            ->where('type', ParticipantAlert::class)
            ->latest()
            ->paginate(25);

        $participants = Participant::query()->accessibleBy($user)
            ->orderBy('first_name')->orderBy('last_name')->get();
        $subscriptions = AlertSubscription::query()->where('user_id', $user->id)
            ->whereIn('participant_id', $participants->pluck('id'))->get()->keyBy('participant_id');

        $preferences = $participants->map(fn (Participant $p) => [
            'participant' => $p,
            'settings' => $alerts->settingsFor($user, $p, $subscriptions->get($p->id)),
            'custom' => $subscriptions->has($p->id),
        ]);

        return view('medixa.alerts.index', [
            'notifications' => $notifications,
            'unread' => $user->unreadNotifications()->where('type', ParticipantAlert::class)->count(),
            'preferences' => $preferences,
        ]);
    }

    /** Mark as read and go to the participant (or the inbox when there is no link). */
    public function open(Request $request, string $notification): RedirectResponse
    {
        $row = $this->find($request, $notification);
        $row->markAsRead();

        return redirect()->to($row->data['url'] ?? route('medixa.alerts.index'));
    }

    public function markRead(Request $request, string $notification): RedirectResponse
    {
        $this->find($request, $notification)->markAsRead();

        return redirect()->route('medixa.alerts.index')->with('status', 'Alert marked as read.');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->where('type', ParticipantAlert::class)->update(['read_at' => now()]);

        return redirect()->route('medixa.alerts.index')->with('status', 'All alerts marked as read.');
    }

    public function preferences(Request $request, SectionPermissions $perms): RedirectResponse
    {
        $validated = $request->validate([
            'prefs' => ['required', 'array'],
            'prefs.*' => ['array'],
            'prefs.*.*' => ['nullable', 'boolean'],
        ]);

        $user = $request->user();
        $rows = [];

        foreach ($validated['prefs'] as $participantId => $values) {
            $participant = Participant::query()->find((int) $participantId);
            abort_unless($participant && $perms->hasAccess($user, $participant), 403);

            $settings = [];
            foreach (AlertDispatcher::SETTINGS as $key) {
                $settings[$key] = filter_var($values[$key] ?? false, FILTER_VALIDATE_BOOLEAN);
            }
            $rows[$participant->id] = $settings;
        }

        foreach ($rows as $participantId => $settings) {
            AlertSubscription::query()->updateOrCreate(
                ['participant_id' => $participantId, 'user_id' => $user->id],
                $settings,
            );
        }

        return redirect()->route('medixa.alerts.index')->with('status', 'Alert preferences saved.');
    }

    private function find(Request $request, string $id): DatabaseNotification
    {
        return $request->user()->notifications()->whereKey($id)->firstOrFail();
    }
}
