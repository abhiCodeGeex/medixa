@extends('medixa.layouts.app')
@section('title', 'Access')
@section('subheading', 'People who can see the participants you manage, and invitations waiting to be accepted.')
@section('content')
    @forelse ($participants as $participant)
        @php($pending = $participant->invitations)
        <div class="mx-card" style="margin-bottom:20px">
            <div class="mx-row" style="justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
                <h2 style="margin:0;font-size:18px">{{ $participant->full_name }}
                    @if ($participant->organisation)<span class="mx-badge mx-badge-muted" style="font-size:12px">Team: {{ $participant->organisation->name }}</span>@endif
                </h2>
                <a class="mx-btn mx-btn-soft mx-btn-sm" href="{{ route('medixa.participants.access.index', $participant) }}">Manage access</a>
            </div>
            <table class="mx-table" style="margin-top:12px">
                <thead><tr><th>Name</th><th>Email</th><th>Level</th><th>Granted</th></tr></thead>
                <tbody>
                @foreach ($participant->accessGrants as $grant)
                    <tr>
                        <td>{{ $grant->user?->name ?? 'Unknown user' }}</td>
                        <td>{{ $grant->user?->email }}</td>
                        <td><span class="mx-badge">{{ $grant->level }} · {{ $grant->levelLabel() }}</span></td>
                        <td>{{ $grant->created_at?->format('j M Y') }}</td>
                    </tr>
                @endforeach
                @foreach ($pending as $invitation)
                    <tr>
                        <td class="mx-muted">Invited</td>
                        <td>{{ $invitation->email }}</td>
                        <td><span class="mx-badge mx-badge-warn">{{ $invitation->level }} · {{ config('medixa.levels.'.$invitation->level) }}</span></td>
                        <td class="mx-muted">Pending, expires {{ $invitation->expires_at?->format('j M Y') }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @empty
        <div class="mx-card" style="text-align:center;padding:40px 20px">
            <h2 style="margin-top:0">No participants to manage yet</h2>
            <p class="mx-muted">You can manage access for participants where you are a {{ config('medixa.levels.'.config('medixa.manage_level', 4)) }} (level {{ config('medixa.manage_level', 4) }}).
                When you create a participant, or someone gives you that level, they'll show up here.</p>
            <p class="mx-muted">Staff who work with all your participants are best added once to your team (organisation): their team level applies to every participant of the organisation.</p>
            @if (Route::has('medixa.participants.index'))
                <a class="mx-btn mx-btn-primary" href="{{ route('medixa.participants.index') }}">Go to participants</a>
            @endif
            @if (Route::has('medixa.team.index'))
                <a class="mx-btn mx-btn-soft" href="{{ route('medixa.team.index') }}">Go to team</a>
            @endif
        </div>
    @endforelse
@endsection
