@extends('medixa.layouts.app')

@section('title', 'Alerts')
@section('subheading', 'Scans, emergency views, "alert carers" requests and incident notes for the participants you support.')

@push('styles')
    <meta name="medixa-vapid-key" content="{{ config('medixa.push.public_key') }}">
    <style>
        .mx-alert-list { list-style: none; margin: 0; padding: 0; }
        .mx-alert-item { display: flex; gap: 12px; align-items: flex-start; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #e5eaf0; }
        .mx-alert-item:last-child { border-bottom: 0; }
        .mx-alert-item.is-unread { background: #eef4ff; margin: 0 -12px; padding: 12px; border-radius: 8px; }
        .mx-alert-item.is-urgent .mx-alert-title { color: #b42318; }
        .mx-alert-title { font-weight: 700; }
        .mx-alert-body { white-space: pre-line; font-size: 14px; margin-top: 4px; }
        .mx-pref-table td, .mx-pref-table th { text-align: center; }
        .mx-pref-table td:first-child, .mx-pref-table th:first-child { text-align: left; }
    </style>
@endpush

@section('header_actions')
    @if ($unread > 0)
        <form method="post" action="{{ route('medixa.alerts.read-all') }}">
            @csrf
            <button type="submit" class="mx-btn mx-btn-soft">Mark all as read</button>
        </form>
    @endif
@endsection

@section('content')
<div class="mx-card">
    <h2 style="margin-top:0">Inbox @if ($unread > 0)<span class="mx-badge mx-badge-warn">{{ $unread }} unread</span>@endif</h2>

    @if ($notifications->isEmpty())
        <p class="mx-muted">No alerts yet.</p>
    @else
        <ul class="mx-alert-list">
            @foreach ($notifications as $n)
                @php($d = $n->data)
                <li class="mx-alert-item {{ $n->read_at ? '' : 'is-unread' }} {{ ($d['alert_type'] ?? '') === 'emergency_alert' ? 'is-urgent' : '' }}">
                    <div>
                        <div class="mx-alert-title">
                            <a href="{{ route('medixa.alerts.open', $n->id) }}">{{ $d['title'] ?? 'Alert' }}</a>
                        </div>
                        @if (! empty($d['body']))
                            <div class="mx-alert-body">{{ $d['body'] }}</div>
                        @endif
                        @if (! empty($d['map_url']))
                            <div style="margin-top:4px"><a href="{{ $d['map_url'] }}" target="_blank" rel="noopener">Open location in Google Maps</a></div>
                        @endif
                        <div class="mx-muted" style="font-size:13px;margin-top:4px">{{ $n->created_at?->diffForHumans() }}</div>
                    </div>
                    @unless ($n->read_at)
                        <form method="post" action="{{ route('medixa.alerts.read', $n->id) }}">
                            @csrf
                            <button type="submit" class="mx-btn mx-btn-soft">Mark read</button>
                        </form>
                    @endunless
                </li>
            @endforeach
        </ul>
        <div style="margin-top:12px">{{ $notifications->links('medixa.partials.pagination') }}</div>
    @endif
</div>

<div class="mx-card" style="margin-top:18px">
    <h2 style="margin-top:0">This device</h2>
    <p class="mx-muted">Get alerts as notifications on this phone or browser (and, later, the Medixa watch app).</p>
    <button type="button" class="mx-btn mx-btn-primary" id="mx-enable-push">Enable notifications on this device</button>
    <span id="mx-push-status" class="mx-muted" role="status" style="margin-left:8px"></span>
</div>

<div class="mx-card" style="margin-top:18px">
    <h2 style="margin-top:0">Alert preferences</h2>
    @if ($preferences->isEmpty())
        <p class="mx-muted">You don't support any participants yet.</p>
    @else
        <form method="post" action="{{ route('medixa.alerts.preferences') }}">
            @csrf @method('PUT')
            <div style="overflow-x:auto">
            <table class="mx-table mx-pref-table">
                <thead>
                    <tr>
                        <th>Participant</th>
                        <th>Scans</th>
                        <th>Emergency</th>
                        <th>Incident notes</th>
                        <th>Email</th>
                        <th>Push</th>
                    </tr>
                </thead>
                <tbody>
                @foreach ($preferences as $row)
                    @php($p = $row['participant'])
                    <tr>
                        <td>
                            {{ $p->full_name }}
                            @unless ($row['custom'])<div class="mx-muted" style="font-size:12px">Default settings</div>@endunless
                        </td>
                        @foreach (\App\Services\Medixa\AlertDispatcher::SETTINGS as $key)
                            <td>
                                <input type="hidden" name="prefs[{{ $p->id }}][{{ $key }}]" value="0">
                                <input type="checkbox" name="prefs[{{ $p->id }}][{{ $key }}]" value="1" @checked($row['settings'][$key]) aria-label="{{ $key }} for {{ $p->full_name }}">
                            </td>
                        @endforeach
                    </tr>
                @endforeach
                </tbody>
            </table>
            </div>
            <p class="mx-muted" style="font-size:13px">Alerts always appear in this inbox. Email and push choose how else you hear about them.</p>
            <button type="submit" class="mx-btn mx-btn-primary">Save preferences</button>
        </form>
    @endif
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/medixa-push.js') }}" defer></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var btn = document.getElementById('mx-enable-push');
            var status = document.getElementById('mx-push-status');
            if (!btn) return;
            btn.addEventListener('click', function () {
                if (!window.MedixaPush) {
                    status.textContent = 'Notifications are not available in this browser.';
                    return;
                }
                status.textContent = 'Asking for permission...';
                Promise.resolve(window.MedixaPush.enable()).then(function (ok) {
                    status.textContent = ok === false ? 'Notifications were not enabled.' : 'Notifications are on for this device.';
                }).catch(function (e) {
                    status.textContent = 'Could not enable notifications' + (e && e.message ? ': ' + e.message : '.');
                });
            });
        });
    </script>
@endpush
