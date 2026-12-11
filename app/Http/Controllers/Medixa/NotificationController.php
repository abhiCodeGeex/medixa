<?php

namespace App\Http\Controllers\Medixa;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\Medixa\ParticipantAlert;
use App\Notifications\Medixa\SectionAlertUpdated;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\View;

/**
 * The bell (top right of every care page) and /care/notifications: the signed-in account's
 * Medixa notifications (section changes such as Red Alerts, and scan / emergency alerts).
 */
class NotificationController extends Controller
{
    /** Notification classes shown under the bell (other database notifications, e.g. admin panel ones, are not). */
    public const TYPES = [SectionAlertUpdated::class, ParticipantAlert::class];

    /** How many the bell's panel lists. */
    public const PANEL_SIZE = 8;

    public static function query(User $user): Builder
    {
        return $user->notifications()->whereIn('type', self::TYPES)->getQuery();
    }

    public static function unreadCount(User $user): int
    {
        return self::query($user)->whereNull('read_at')->count();
    }

    /** @return \Illuminate\Support\Collection<int, DatabaseNotification> */
    public static function latest(User $user, int $limit = self::PANEL_SIZE)
    {
        return self::query($user)->latest()->limit($limit)->get();
    }

    public function index(Request $request): View
    {
        $user = $request->user();

        return view('medixa.notifications.index', [
            'notifications' => self::query($user)->latest()->paginate(20),
            'unread' => self::unreadCount($user),
        ]);
    }

    /** Mark as read and go to the patient (or the list when there is no link). */
    public function open(Request $request, string $notification): RedirectResponse
    {
        $row = $this->find($request, $notification);
        $row->markAsRead();

        return redirect()->to($row->data['url'] ?? route('medixa.notifications.index'));
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        self::query($request->user())->whereNull('read_at')->update(['read_at' => now()]);

        return back(fallback: route('medixa.notifications.index'))->with('status', 'All notifications marked as read.');
    }

    private function find(Request $request, string $id): DatabaseNotification
    {
        return self::query($request->user())->whereKey($id)->firstOrFail();
    }
}
