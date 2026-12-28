<?php

namespace App\Http\Controllers\Mavira;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\Mavira\PatientAlert;
use App\Notifications\Mavira\SectionAlertUpdated;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\View;

/**
 * The bell (top right of every care page) and /care/notifications: the signed-in account's
 * Mavira Health notifications (section changes such as Red Alerts, and scan / emergency alerts).
 */
class NotificationController extends Controller
{
    /** Notification classes shown under the bell (other database notifications, e.g. admin panel ones, are not). */
    public const TYPES = [SectionAlertUpdated::class, PatientAlert::class];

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

        return view('mavira.notifications.index', [
            'notifications' => self::query($user)->latest()->paginate(20),
            'unread' => self::unreadCount($user),
        ]);
    }

    /** Mark as read and go to the patient (or the list when there is no link). */
    public function open(Request $request, string $notification): RedirectResponse
    {
        $row = $this->find($request, $notification);
        $row->markAsRead();

        return redirect()->to(self::linkOnThisSite($row->data['url'] ?? null, route('mavira.notifications.index')));
    }

    /**
     * A notification's saved link on the current site address. Only its path, query and fragment
     * are kept, so links saved under an older address (e.g. a stopped tunnel) still open, and a
     * saved link can never send someone to another site.
     */
    public static function linkOnThisSite(?string $saved, string $fallback): string
    {
        $parts = is_string($saved) ? parse_url($saved) : false;
        if (! is_array($parts) || ! isset($parts['path']) || ! str_starts_with($parts['path'], '/')) {
            return $fallback;
        }

        return url($parts['path'])
            .(isset($parts['query']) ? '?'.$parts['query'] : '')
            .(isset($parts['fragment']) ? '#'.$parts['fragment'] : '');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        self::query($request->user())->whereNull('read_at')->update(['read_at' => now()]);

        return back(fallback: route('mavira.notifications.index'))->with('status', 'All notifications marked as read.');
    }

    private function find(Request $request, string $id): DatabaseNotification
    {
        return self::query($request->user())->whereKey($id)->firstOrFail();
    }
}
