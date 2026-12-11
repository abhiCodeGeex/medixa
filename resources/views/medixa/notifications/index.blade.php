@extends('medixa.layouts.app')

@section('title', 'Notifications')
@section('subheading', 'Changes to Red Alerts and High Risk Health Conditions, and alerts for the patients you support.')

@push('styles')
    <style>
        .mx-note-list { list-style: none; margin: 0; padding: 0; }
        .mx-note-item { padding: 12px; border-bottom: 1px solid #e5eaf0; border-radius: 8px; }
        .mx-note-item:last-child { border-bottom: 0; }
        .mx-note-item.is-unread { background: #eef4ff; }
        .mx-note-item.is-urgent .mx-note-title { color: #b42318; }
        .mx-note-title { font-weight: 600; }
        .mx-note-item.is-unread .mx-note-title { font-weight: 700; }
        .mx-note-body { white-space: pre-line; font-size: 14px; margin-top: 4px; }
    </style>
@endpush

@section('header_actions')
    @if ($unread > 0)
        <form method="post" action="{{ route('medixa.notifications.read-all') }}">
            @csrf
            <button type="submit" class="mx-btn mx-btn-soft">Mark all as read</button>
        </form>
    @endif
@endsection

@section('content')
<div class="mx-card">
    <h2 style="margin-top:0">All notifications @if ($unread > 0)<span class="mx-badge mx-badge-warn">{{ $unread }} unread</span>@endif</h2>

    @if ($notifications->isEmpty())
        <p class="mx-muted">No notifications yet.</p>
    @else
        <ul class="mx-note-list">
            @foreach ($notifications as $n)
                @php($d = $n->data)
                <li @class(['mx-note-item', 'is-unread' => ! $n->read_at, 'is-urgent' => ($d['alert_type'] ?? '') === 'emergency_alert'])>
                    <div class="mx-note-title">
                        <a href="{{ route('medixa.notifications.open', $n->id) }}">{{ $d['title'] ?? 'Notification' }}</a>
                        @unless ($n->read_at)<span class="mx-badge mx-badge-warn">New</span>@endunless
                    </div>
                    @if (! empty($d['body']))
                        <div class="mx-note-body">{{ $d['body'] }}</div>
                    @endif
                    @if (! empty($d['map_url']))
                        <div style="margin-top:4px"><a href="{{ $d['map_url'] }}" target="_blank" rel="noopener">Open location in Google Maps</a></div>
                    @endif
                    <div class="mx-muted" style="font-size:13px;margin-top:4px"><time datetime="{{ $n->created_at?->toIso8601String() }}">{{ $n->created_at?->diffForHumans() }}</time></div>
                </li>
            @endforeach
        </ul>
        <div style="margin-top:12px">{{ $notifications->links('medixa.partials.pagination') }}</div>
    @endif
</div>
@endsection
