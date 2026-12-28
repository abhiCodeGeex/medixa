<?php

namespace App\Http\Controllers\Mavira;

use App\Http\Controllers\Controller;
use App\Models\Mavira\AlertSubscription;
use App\Models\Mavira\Patient;
use App\Notifications\Mavira\PatientAlert;
use App\Services\Mavira\AlertDispatcher;
use App\Services\Mavira\SectionPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\View;

/** Alerts inbox (database notifications) + per-patient alert preferences. */
class AlertController extends Controller
{
    public function index(Request $request, AlertDispatcher $alerts): View
    {
        $user = $request->user();

        $notifications = $user->notifications()
            ->where('type', PatientAlert::class)
            ->latest()
            ->paginate(25);

        $patients = Patient::query()->accessibleBy($user)
            ->orderBy('first_name')->orderBy('last_name')->get();
        $subscriptions = AlertSubscription::query()->where('user_id', $user->id)
            ->whereIn('patient_id', $patients->pluck('id'))->get()->keyBy('patient_id');

        $preferences = $patients->map(fn (Patient $p) => [
            'patient' => $p,
            'settings' => $alerts->settingsFor($user, $p, $subscriptions->get($p->id)),
            'custom' => $subscriptions->has($p->id),
        ]);

        return view('mavira.alerts.index', [
            'notifications' => $notifications,
            'unread' => $user->unreadNotifications()->where('type', PatientAlert::class)->count(),
            'preferences' => $preferences,
        ]);
    }

    /** Mark as read and go to the patient (or the inbox when there is no link). */
    public function open(Request $request, string $notification): RedirectResponse
    {
        $row = $this->find($request, $notification);
        $row->markAsRead();

        return redirect()->to(NotificationController::linkOnThisSite($row->data['url'] ?? null, route('mavira.alerts.index')));
    }

    public function markRead(Request $request, string $notification): RedirectResponse
    {
        $this->find($request, $notification)->markAsRead();

        return redirect()->route('mavira.alerts.index')->with('status', 'Alert marked as read.');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->where('type', PatientAlert::class)->update(['read_at' => now()]);

        return redirect()->route('mavira.alerts.index')->with('status', 'All alerts marked as read.');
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

        foreach ($validated['prefs'] as $patientId => $values) {
            $patient = Patient::query()->find((int) $patientId);
            abort_unless($patient && $perms->hasAccess($user, $patient), 403);

            $settings = [];
            foreach (AlertDispatcher::SETTINGS as $key) {
                $settings[$key] = filter_var($values[$key] ?? false, FILTER_VALIDATE_BOOLEAN);
            }
            $rows[$patient->id] = $settings;
        }

        foreach ($rows as $patientId => $settings) {
            AlertSubscription::query()->updateOrCreate(
                ['patient_id' => $patientId, 'user_id' => $user->id],
                $settings,
            );
        }

        return redirect()->route('mavira.alerts.index')->with('status', 'Alert preferences saved.');
    }

    private function find(Request $request, string $id): DatabaseNotification
    {
        return $request->user()->notifications()->whereKey($id)->firstOrFail();
    }
}
