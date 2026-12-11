@extends('medixa.layouts.app')
@section('title', 'Access · '.$participant->full_name)
@section('heading', 'Who can see '.$participant->full_name)
@section('subheading', 'Invite people and choose their role on this participant.')
@section('header_actions')
    @if (Route::has('medixa.participants.show'))
        <a class="mx-btn mx-btn-soft" href="{{ route('medixa.participants.show', $participant) }}">Back to profile</a>
    @endif
@endsection
@push('styles')
<style>
    .mx-access-actions { display:flex; gap:10px; align-items:center; flex-wrap:nowrap; }
    .mx-access-actions select { min-width: 150px; }
    .mx-access-actions label { display:inline-flex; gap:6px; align-items:center; margin:0; font-weight:500; white-space:nowrap; }
    .mx-matrix td, .mx-matrix th { text-align:center; }
    .mx-matrix td:first-child, .mx-matrix th:first-child { text-align:left; }
    .mx-tick-on { color:#0a7a3e; font-weight:700; }
    .mx-tick-off { color:#9aa8b4; }
    .mx-table-wrap { overflow-x:auto; }
</style>
@endpush
@section('content')
    <div class="mx-card" style="margin-bottom:20px">
        <h2 style="margin-top:0;font-size:18px">People with access</h2>
        <div class="mx-table-wrap">
        <table class="mx-table">
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Granted</th><th></th></tr></thead>
            <tbody>
            @foreach ($grants as $grant)
                @php
                    $isSelf = (int) $grant->user_id === (int) auth()->id();
                    $isOwnerRow = (int) $grant->user_id === (int) $participant->owner_user_id;
                @endphp
                <tr>
                    <td>{{ $grant->user?->name ?? 'Unknown user' }}
                        @if ($isOwnerRow)<span class="mx-badge mx-badge-muted">Owner</span>@endif
                        @if ($isSelf)<span class="mx-badge mx-badge-muted">You</span>@endif
                    </td>
                    <td>{{ $grant->user?->email }}</td>
                    <td>
                        @if ($isSelf || $isOwnerRow)
                            {{-- Nobody changes their own role; the owner is always a Manager. --}}
                            <span class="mx-badge">{{ $grant->describe() }}</span>
                            <div class="mx-muted" style="font-size:12px;margin-top:4px">{{ $isSelf ? 'Another manager can change your role.' : 'The owner is always a Manager.' }}</div>
                        @else
                            <form method="post" action="{{ route('medixa.participants.access.update', [$participant, $grant]) }}" class="mx-access-actions">
                                @csrf @method('PUT')
                                <select name="role" aria-label="Role for {{ $grant->user?->name }}">
                                    @foreach ($roles as $value => $label)
                                        <option value="{{ $value }}" @selected($grant->role === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <label title="May add, change and remove information in the sections they can see (Managers always can)">
                                    <input type="checkbox" name="can_edit" value="1" @checked($grant->can_edit || $grant->role === 'manager')> Edit Profile
                                </label>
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
            <p class="mx-muted">Team members can open every participant of {{ $organisation->name }} with their team role. Change their role on the team page. When someone has both, the stronger role applies (Manager, then Doctor, Carer, Family), and Edit Profile if either has it.</p>
            @if ($orgMembers->isEmpty())
                <p class="mx-muted">No team members.</p>
            @else
                <div class="mx-table-wrap">
                <table class="mx-table">
                    <thead><tr><th>Name</th><th>Email</th><th>Team role</th><th>Added</th></tr></thead>
                    <tbody>
                    @foreach ($orgMembers as $member)
                        <tr>
                            <td>{{ $member->user?->name ?? 'Unknown user' }}
                                @if ((int) $member->user_id === (int) $organisation->owner_user_id)<span class="mx-badge mx-badge-muted">Owner</span>@endif
                                @if ((int) $member->user_id === (int) auth()->id())<span class="mx-badge mx-badge-muted">You</span>@endif
                            </td>
                            <td>{{ $member->user?->email }}</td>
                            <td><span class="mx-badge">{{ $member->describe() }}</span></td>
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
                <thead><tr><th>Email</th><th>Role</th><th>Invited</th><th>Expires</th><th></th></tr></thead>
                <tbody>
                @foreach ($invitations as $invitation)
                    <tr>
                        <td>{{ $invitation->email }}</td>
                        <td><span class="mx-badge mx-badge-warn">{{ $invitation->describe() }}</span></td>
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
        <h2 style="margin-top:0;font-size:18px">Add authorised user</h2>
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
                    <label for="invite-role">Role</label>
                    <select id="invite-role" name="role" required>
                        @foreach ($roles as $value => $label)
                            <option value="{{ $value }}" @selected(old('role', 'family') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="mx-field">
                <label style="display:flex;gap:8px;align-items:center;font-weight:500">
                    <input type="checkbox" name="can_edit" value="1" @checked(old('can_edit'))>
                    Edit Profile — may add, change and remove information in the sections they can see (Managers always can)
                </label>
            </div>
            <button type="submit" class="mx-btn mx-btn-primary">Send invitation</button>
        </form>

        <h3 style="font-size:15px;margin:24px 0 8px">Who sees which section of {{ $participant->first_name }}'s profile</h3>
        <p class="mx-muted" style="margin-top:0">Managers see every section and also manage access. Care notes are open to everyone with access.
            @if (Route::has('medixa.participants.settings'))<a href="{{ route('medixa.participants.settings', $participant) }}">Change the ticks</a>.@endif</p>
        <div class="mx-table-wrap">
        <table class="mx-table mx-matrix">
            <thead><tr><th>Section</th>@foreach ($audiences as $tick => $label)<th>{{ $label }}</th>@endforeach</tr></thead>
            <tbody>
            @foreach ($visibility as $row)
                <tr>
                    <td>{{ $row['label'] }}@if (! $row['ticks']['show']) <span class="mx-badge mx-badge-muted">Hidden</span>@endif</td>
                    @foreach ($audiences as $tick => $label)
                        @php($on = $row['ticks']['show'] && $row['ticks'][$tick])
                        <td class="{{ $on ? 'mx-tick-on' : 'mx-tick-off' }}" title="{{ $on ? 'Sees this section' : 'Does not see this section' }}">{{ $on ? '✓' : '–' }}</td>
                    @endforeach
                </tr>
            @endforeach
            </tbody>
        </table>
        </div>
    </div>
@endsection
