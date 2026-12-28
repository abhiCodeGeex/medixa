{{--
    Notification bell (top right of every care page). Included by mavira.layouts.app with
    $unread (int) and $items (latest Mavira Health database notifications). The button opens a panel;
    Esc, a click outside or the button again closes it. Without JS the "See all" page still works.
--}}
@php($label = $unread > 0 ? 'Notifications, '.$unread.' unread' : 'Notifications')
<div class="mx-bell" data-mx-bell>
    <button type="button" class="mx-bell-btn" id="mx-bell-btn" aria-haspopup="true" aria-expanded="false" aria-controls="mx-bell-panel" aria-label="{{ $label }}">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 8 3 8H3s3-1 3-8"/><path d="M10 20a2 2 0 0 0 4 0"/></svg>
        @if ($unread > 0)
            <span class="mx-bell-count" data-mx-bell-count aria-hidden="true">{{ $unread > 99 ? '99+' : $unread }}</span>
        @endif
    </button>
    <div class="mx-bell-panel" id="mx-bell-panel" role="region" aria-label="Notifications" hidden>
        <div class="mx-bell-head">
            <strong>Notifications</strong>
            @if ($unread > 0)
                <form method="post" action="{{ route('mavira.notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="mx-link-btn mx-bell-readall">Mark all as read</button>
                </form>
            @endif
        </div>
        @if ($items->isEmpty())
            <p class="mx-bell-empty">No notifications yet.</p>
        @else
            <ul class="mx-bell-list">
                @foreach ($items as $n)
                    <li @class(['mx-bell-item', 'is-unread' => ! $n->read_at])>
                        <a href="{{ route('mavira.notifications.open', $n->id) }}">
                            <span class="mx-bell-title">{{ $n->data['title'] ?? 'Notification' }}</span>
                            <span class="mx-bell-time"><time datetime="{{ $n->created_at?->toIso8601String() }}">{{ $n->created_at?->diffForHumans() }}</time>@unless ($n->read_at)<span class="mx-sr"> (unread)</span>@endunless</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
        <div class="mx-bell-foot"><a href="{{ route('mavira.notifications.index') }}">See all notifications</a></div>
    </div>
</div>

@once
<style>
    .mx-topbar { display: flex; align-items: center; justify-content: flex-end; gap: 12px; margin: -12px 0 10px; }
    .mx-topbar .mx-burger { margin: 0 auto 0 0; }
    .mx-sr { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; border: 0; }
    .mx-bell { position: relative; }
    .mx-bell-btn { position: relative; display: inline-grid; place-items: center; width: 44px; height: 44px; border-radius: 12px; border: 1px solid var(--mx-line); background: #fff; color: var(--mx-navy); cursor: pointer; }
    .mx-bell-btn:hover, .mx-bell-btn[aria-expanded=true] { border-color: var(--mx-blue); color: var(--mx-blue); background: var(--mx-soft); }
    .mx-bell-count { position: absolute; top: -6px; right: -6px; min-width: 20px; height: 20px; padding: 0 5px; border-radius: 999px; background: #E53E3E; color: #fff; font-size: 11px; font-weight: 700; line-height: 20px; text-align: center; }
    .mx-bell-panel { position: absolute; right: 0; top: calc(100% + 8px); width: 360px; max-width: calc(100vw - 32px); background: #fff; border: 1px solid var(--mx-line); border-radius: 14px; box-shadow: 0 12px 32px rgba(16, 44, 63, .18); z-index: 40; overflow: hidden; }
    .mx-bell-panel[hidden] { display: none; }
    .mx-bell-head { display: flex; justify-content: space-between; align-items: center; gap: 8px; padding: 12px 16px; border-bottom: 1px solid var(--mx-line); }
    .mx-bell-head form { margin: 0; }
    .mx-bell-readall { color: var(--mx-blue); font-size: 13px; }
    .mx-bell-list { list-style: none; margin: 0; padding: 0; max-height: 60vh; overflow-y: auto; }
    .mx-bell-item a { display: block; padding: 10px 16px; text-decoration: none; color: var(--mx-navy); border-bottom: 1px solid #EEF3F7; }
    .mx-bell-item a:hover, .mx-bell-item a:focus-visible { background: #F5F9FC; }
    .mx-bell-item.is-unread a { background: #EEF4FF; }
    .mx-bell-item.is-unread .mx-bell-title { font-weight: 700; }
    .mx-bell-title { display: block; font-size: 14px; }
    .mx-bell-time { display: block; font-size: 12px; color: var(--mx-muted); margin-top: 2px; }
    .mx-bell-empty { margin: 0; padding: 16px; color: var(--mx-muted); font-size: 14px; }
    .mx-bell-foot { padding: 10px 16px; font-size: 14px; text-align: center; }
    @media (max-width: 860px) {
        .mx-topbar { margin: 0 0 14px; }
        .mx-topbar .mx-burger { margin: 0 auto 0 0; }
        .mx-bell-panel { position: fixed; left: 16px; right: 16px; top: 70px; width: auto; max-width: none; }
    }
</style>
<script>
    (function () {
        var root = document.querySelector('[data-mx-bell]');
        if (!root) return;
        var btn = root.querySelector('#mx-bell-btn');
        var panel = root.querySelector('#mx-bell-panel');
        function setOpen(open, focusButton) {
            panel.hidden = !open;
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (open) {
                var first = panel.querySelector('a, button');
                if (first) first.focus();
            } else if (focusButton) {
                btn.focus();
            }
        }
        btn.addEventListener('click', function () { setOpen(panel.hidden, false); });
        document.addEventListener('keydown', function (e) {
            if ((e.key === 'Escape' || e.key === 'Esc') && !panel.hidden) { e.preventDefault(); setOpen(false, true); }
        });
        document.addEventListener('click', function (e) {
            if (!panel.hidden && !root.contains(e.target)) setOpen(false, false);
        });
        root.addEventListener('focusout', function (e) {
            if (!panel.hidden && e.relatedTarget && !root.contains(e.relatedTarget)) setOpen(false, false);
        });
    })();
</script>
@endonce
