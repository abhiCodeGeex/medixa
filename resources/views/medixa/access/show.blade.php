@extends('medixa.layouts.app')
@section('title', 'Access · '.$participant->full_name)
@section('heading', 'Who can see '.$participant->full_name)
@section('subheading', 'Invite people and set what level they hold on this participant.')
@section('header_actions')
    @if (Route::has('medixa.participants.show'))
        <a class="mx-btn mx-btn-soft" href="{{ route('medixa.participants.show', $participant) }}">Back to profile</a>
    @endif
@endsection
@push('styles')
<style>
    .mx-access-actions { display:flex; gap:8px; align-items:center; flex-wrap:nowrap; }
    .mx-access-actions select { min-width: 210px; }
    .mx-matrix td, .mx-matrix th { text-align:center; }
    .mx-matrix td:first-child, .mx-matrix th:first-child { text-align:left; }
    .mx-perm-edit { color:#0a7a3e; font-weight:600; }
    .mx-perm-view { color:#0B52CC; }
    .mx-perm-none { color:#9aa8b4; }
    .mx-table-wrap { overflow-x:auto; }
</style>
@endpush
@section('content')
    <div class="mx-card" style="margin-bottom:20px">
        <h2 style="margin-top:0;font-size:18px">People with access</h2>
        <div class="mx-table-wrap">
        <table class="mx-table">
            <thead><tr><th>Name</th><th>Email</th><th>Level</th><th>Granted</th><th></th></tr></thead>
            <tbody>
            @foreach ($grants as $grant)
                <tr>
                    <td>{{ $grant->user?->name ?? 'Unknown user' }}
                        @if ((int) $grant->user_id === (int) $participant->owner_user_id)<span class="mx-badge mx-badge-muted">Owner</span>@endif
                        @if ((int) $grant->user_id === (int) auth()->id())<span class="mx-badge mx-badge-muted">You</span>@endif
                    </td>
                    <td>{{ $grant->user?->email }}</td>
                    @php
                        $isSelf = (int) $grant->user_id === (int) auth()->id();
                        $isOwnerRow = (int) $grant->user_id === (int) $participant->owner_user_id;
                    @endphp
                    <td>
                        @if ($isSelf || $isOwnerRow)
                            {{-- Nobody changes their own level; the owner always keeps manager level. --}}
                            <span class="mx-badge">{{ $grant->level }} · {{ $levels[$grant->level] ?? 'Level '.$grant->level }}</span>
                            <div class="mx-muted" style="font-size:12px;margin-top:4px">{{ $isSelf ? 'Another manager can change your level.' : 'The owner always keeps this level.' }}</div>
                        @else
                            <form method="post" action="{{ route('medixa.participants.access.update', [$participant, $grant]) }}" class="mx-access-actions">
                                @csrf @method('PUT')
                                <select name="level" aria-label="Level for {{ $grant->user?->name }}">
                                    @foreach ($levels as $value => $label)
                                        <option value="{{ $value }}" @selected($grant->level === (int) $value)>{{ $value }} · {{ $label }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="mx-btn mx-btn-soft mx-btn-sm">Save</button>
                            </form>
                        @endif
                    </td>
                    <td>{{ $grant->created_at?->format('j M Y') }}@if ($grant->grantedBy)<br><span class="mx-muted">by {{ $grant->grantedBy->name }}</span>@endif</td>
                    <td>
                        @if (! $isOwnerRow && ! $isSelf)
                            <form method="post" action="{{ route('medixa.participants.access.destroy', [$participant, $grant]) }}" onsubmit="return confirm('Remove access for {{ e($grant->user?->name) }}?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="mx-btn mx-btn-danger mx-btn-sm">Remove</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        </div>
    </div>

    @if ($organisation)
        <div class="mx-card" style="margin-bottom:20px">
            <div class="mx-row" style="justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
                <h2 style="margin:0;font-size:18px">Via organisation: {{ $organisation->name }}</h2>
                @if (Route::has('medixa.team.index'))
                    <a class="mx-btn mx-btn-soft mx-btn-sm" href="{{ route('medixa.team.index') }}">Manage team</a>
                @endif
            </div>
            <p class="mx-muted">Team members can open every participant of {{ $organisation->name }} at their team level. Change their level on the team page. When someone has both, the higher level applies.</p>
            @if ($orgMembers->isEmpty())
                <p class="mx-muted">No team members.</p>
            @else
                <div class="mx-table-wrap">
                <table class="mx-table">
                    <thead><tr><th>Name</th><th>Email</th><th>Team level</th><th>Added</th></tr></thead>
                    <tbody>
                    @foreach ($orgMembers as $member)
                        <tr>
                            <td>{{ $member->user?->name ?? 'Unknown user' }}
                                @if ((int) $member->user_id === (int) $organisation->owner_user_id)<span class="mx-badge mx-badge-muted">Owner</span>@endif
                                @if ((int) $member->user_id === (int) auth()->id())<span class="mx-badge mx-badge-muted">You</span>@endif
                            </td>
                            <td>{{ $member->user?->email }}</td>
                            <td><span class="mx-badge">{{ $member->level }} · {{ $member->levelLabel() }}</span></td>
                            <td>{{ $member->created_at?->format('j M Y') }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                </div>
            @endif
        </div>
    @endif

    <div class="mx-card" style="margin-bottom:20px">
        <h2 style="margin-top:0;font-size:18px">Pending invitations</h2>
        @if ($invitations->isEmpty())
            <p class="mx-muted">No invitations waiting.</p>
        @else
            <table class="mx-table">
                <thead><tr><th>Email</th><th>Level</th><th>Invited</th><th>Expires</th><th></th></tr></thead>
                <tbody>
                @foreach ($invitations as $invitation)
                    <tr>
                        <td>{{ $invitation->email }}</td>
                        <td><span class="mx-badge mx-badge-warn">{{ $invitation->level }} · {{ $levels[$invitation->level] ?? '' }}</span></td>
                        <td>{{ $invitation->created_at?->format('j M Y') }}@if ($invitation->inviter)<br><span class="mx-muted">by {{ $invitation->inviter->name }}</span>@endif</td>
                        <td>{{ $invitation->expires_at?->format('j M Y') }}</td>
                        <td>
                            <form method="post" action="{{ route('medixa.participants.invitations.destroy', [$participant, $invitation]) }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="mx-btn mx-btn-soft mx-btn-sm">Cancel</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="mx-card">
        <h2 style="margin-top:0;font-size:18px">Invite someone</h2>
        <p class="mx-muted">For this participant only (for example family). If they already have a {{ config('medixa.brand.name') }} account they get access straight away. Otherwise we email them a link to create an account and accept.
            @if (Route::has('medixa.team.index'))To give staff access to every participant at once, <a href="{{ route('medixa.team.index') }}">invite them to your team</a>.@endif</p>
        <form method="post" action="{{ route('medixa.participants.invitations.store', $participant) }}">
            @csrf
            <div class="mx-grid-2">
                <div class="mx-field">
                    <label for="invite-email">Email</label>
                    <input type="email" id="invite-email" name="email" value="{{ old('email') }}" required>
                </div>
                <div class="mx-field">
                    <label for="invite-level">Level</label>
                    <select id="invite-level" name="level" required>
                        @foreach ($levels as $value => $label)
                            <option value="{{ $value }}" @selected((int) old('level', 1) === (int) $value)>{{ $value }} · {{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <button type="submit" class="mx-btn mx-btn-primary">Send invitation</button>
        </form>

        <h3 style="font-size:15px;margin:24px 0 8px">What each level can do by default</h3>
        <p class="mx-muted" style="margin-top:0">Level {{ config('medixa.manage_level', 4) }} can also invite people and change access. Section permissions can be adjusted per participant.</p>
        <div class="mx-table-wrap">
        <table class="mx-table mx-matrix">
            <thead><tr><th>Section</th>@foreach ($levels as $value => $label)<th title="{{ $label }}">L{{ $value }}<br><span class="mx-muted" style="font-weight:400;font-size:12px">{{ $label }}</span></th>@endforeach</tr></thead>
            <tbody>
            @foreach ($matrix as $row)
                <tr>
                    <td>{{ $row['label'] }}</td>
                    @foreach ($levels as $value => $label)
                        @php($actions = (array) ($row['levels'][$value] ?? []))
                        @php($class = $actions === [] ? 'none' : (count(array_diff($actions, ['view'])) > 0 ? 'edit' : 'view'))
                        <td class="mx-perm-{{ $class }}" title="{{ $actions === [] ? 'No access' : implode(', ', array_map(fn ($a) => $actionLabels[$a][1] ?? $a, $actions)) }}">
                            @if ($actions === [])
                                –
                            @else
                                {{ implode(' ', array_map(fn ($a) => $actionLabels[$a][0] ?? $a, $actions)) }}
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
            </tbody>
        </table>
        </div>
        <p class="mx-muted" style="font-size:13px">
            @foreach ($actionLabels as [$letter, $word])<strong>{{ $letter }}</strong> = {{ $word }}@if (! $loop->last) · @endif @endforeach
            · – = no access
        </p>
    </div>
@endsection
