@extends('medixa.layouts.app')
@section('title', 'Team · '.$organisation->name)
@section('heading', $organisation->name)
@section('subheading', 'Your organisation and its team. Each team member holds one role that applies to every participant of the organisation.')
@push('styles')
<style>
    .mx-team-actions { display:flex; gap:8px; align-items:center; flex-wrap:nowrap; }
    .mx-team-actions select { min-width: 150px; }
    .mx-team-actions label { display:inline-flex; gap:6px; align-items:center; margin:0; font-weight:500; white-space:nowrap; }
    .mx-table-wrap { overflow-x:auto; }
</style>
@endpush
@section('content')
    <div class="mx-card" style="margin-bottom:20px">
        <h2 style="margin-top:0;font-size:18px">Organisation details</h2>
        @if ($canManage)
            <form method="post" action="{{ route('medixa.team.update') }}">
                @csrf @method('PUT')
                <div class="mx-grid-3">
                    <div class="mx-field">
                        <label for="org-name">Name</label>
                        <input type="text" id="org-name" name="name" value="{{ old('name', $organisation->name) }}" required maxlength="255">
                    </div>
                    <div class="mx-field">
                        <label for="org-abn">ABN</label>
                        <input type="text" id="org-abn" name="abn" value="{{ old('abn', $organisation->abn) }}" maxlength="20">
                    </div>
                    <div class="mx-field">
                        <label for="org-phone">Phone</label>
                        <input type="text" id="org-phone" name="phone" value="{{ old('phone', $organisation->phone) }}" maxlength="40">
                    </div>
                </div>
                <button type="submit" class="mx-btn mx-btn-soft">Save details</button>
            </form>
        @else
            <p>
                @if ($organisation->abn)ABN {{ $organisation->abn }}<br>@endif
                @if ($organisation->phone)Phone {{ $organisation->phone }}<br>@endif
                Owner: {{ $organisation->owner?->name }}
            </p>
        @endif
        <p class="mx-muted" style="margin-bottom:0">{{ $participantCount }} {{ \Illuminate\Support\Str::plural('participant', $participantCount) }} in this organisation.
            @if ($myMembership)Your team role: <strong>{{ $myMembership->describe() }}</strong>.@endif</p>
    </div>

    <div class="mx-card" style="margin-bottom:20px">
        <h2 style="margin-top:0;font-size:18px">Team members</h2>
        <div class="mx-table-wrap">
        <table class="mx-table">
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Added</th>@if ($canManage)<th></th>@endif</tr></thead>
            <tbody>
            @foreach ($members as $member)
                @php($memberIsOwner = (int) $member->user_id === (int) $organisation->owner_user_id)
                <tr>
                    <td>{{ $member->user?->name ?? 'Unknown user' }}
                        @if ($memberIsOwner)<span class="mx-badge mx-badge-muted">Owner</span>@endif
                        @if ((int) $member->user_id === (int) auth()->id())<span class="mx-badge mx-badge-muted">You</span>@endif
                    </td>
                    <td>{{ $member->user?->email }}</td>
                    <td>
                        @if ($canManage && ! $memberIsOwner && (int) $member->user_id !== (int) auth()->id())
                            <form method="post" action="{{ route('medixa.team.members.update', $member) }}" class="mx-team-actions">
                                @csrf @method('PUT')
                                <select name="role" aria-label="Team role for {{ $member->user?->name }}">
                                    @foreach ($roles as $value => $label)
                                        <option value="{{ $value }}" @selected($member->role === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <label title="May add, change and remove information in the sections they can see (Managers always can)">
                                    <input type="checkbox" name="can_edit" value="1" @checked($member->can_edit || $member->role === 'manager')> Edit Profile
                                </label>
                                <button type="submit" class="mx-btn mx-btn-soft mx-btn-sm">Save</button>
                            </form>
                        @else
                            <span class="mx-badge">{{ $member->describe() }}</span>
                        @endif
                    </td>
                    <td>{{ $member->created_at?->format('j M Y') }}</td>
                    @if ($canManage)
                        <td>
                            @if (! $memberIsOwner && (int) $member->user_id !== (int) auth()->id())
                                <form method="post" action="{{ route('medixa.team.members.destroy', $member) }}" onsubmit="return confirm('Remove {{ e($member->user?->name) }} from the team?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="mx-btn mx-btn-danger mx-btn-sm">Remove</button>
                                </form>
                            @endif
                        </td>
                    @endif
                </tr>
            @endforeach
            </tbody>
        </table>
        </div>
        @if ($myMembership && ! $isOwner)
            <form method="post" action="{{ route('medixa.team.leave') }}" style="margin-top:16px" onsubmit="return confirm('Leave {{ e($organisation->name) }}? You will lose access to its participants unless you were given access to them directly.')">
                @csrf
                <button type="submit" class="mx-btn mx-btn-soft">Leave organisation</button>
            </form>
        @endif
    </div>

    @if ($canManage)
        <div class="mx-card" style="margin-bottom:20px">
            <h2 style="margin-top:0;font-size:18px">Pending team invitations</h2>
            @if ($invitations->isEmpty())
                <p class="mx-muted">No invitations waiting.</p>
            @else
                <div class="mx-table-wrap">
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
                                <form method="post" action="{{ route('medixa.team.invitations.destroy', $invitation) }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="mx-btn mx-btn-soft mx-btn-sm">Cancel</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                </div>
            @endif
        </div>

        <div class="mx-card">
            <h2 style="margin-top:0;font-size:18px">Invite a team member</h2>
            <p class="mx-muted">The role you choose applies to every participant of {{ $organisation->name }}, including ones added later.
                If they already have a {{ config('medixa.brand.name') }} account they are added straight away; otherwise we email them a link to create an account and accept.
                To give someone (for example family) access to one participant only, use that participant's access page.</p>
            <form method="post" action="{{ route('medixa.team.invitations.store') }}">
                @csrf
                <div class="mx-grid-2">
                    <div class="mx-field">
                        <label for="team-invite-email">Email</label>
                        <input type="email" id="team-invite-email" name="email" value="{{ old('email') }}" required>
                    </div>
                    <div class="mx-field">
                        <label for="team-invite-role">Role</label>
                        <select id="team-invite-role" name="role" required>
                            @foreach ($roles as $value => $label)
                                <option value="{{ $value }}" @selected(old('role', 'carer') === $value)>{{ $label }}</option>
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
        </div>
    @endif
@endsection
