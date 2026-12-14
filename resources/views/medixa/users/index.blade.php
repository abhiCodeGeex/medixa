@extends('medixa.layouts.app')

@section('title', 'Access & Permissions')
@section('subheading', 'The people who look after your patients. Each user has one role (Family, Carer or Doctor) and Edit Profile for all the patients you assign to them.')

@section('header_actions')
    <a href="{{ route('medixa.users.create') }}" class="mx-btn mx-btn-primary">+ New user</a>
@endsection

@push('styles')
<style>
    .mx-table-wrap { overflow-x: auto; }
    .mx-user-actions { display: flex; gap: 6px; justify-content: flex-end; flex-wrap: wrap; }
    .mx-ufilter { display: grid; grid-template-columns: minmax(200px, 2fr) repeat(3, minmax(130px, 1fr)) minmax(170px, 1.4fr) auto; gap: 10px; align-items: end; margin-bottom: 16px; }
    .mx-ufilter .mx-field { margin: 0; }
    .mx-ufilter .mx-field label { font-size: 12px; text-transform: uppercase; letter-spacing: .04em; color: var(--mx-muted); }
    .mx-ufilter-actions { display: flex; gap: 8px; }
    .mx-ufilter-actions .mx-btn { white-space: nowrap; }
    @media (max-width: 1100px) { .mx-ufilter { grid-template-columns: repeat(3, minmax(0, 1fr)); } .mx-ufilter-q { grid-column: span 2; } }
    @media (max-width: 600px) { .mx-ufilter { grid-template-columns: 1fr 1fr; } .mx-ufilter-q, .mx-ufilter-patient, .mx-ufilter-actions { grid-column: 1 / -1; } }
    .mx-users-summary { font-size: 14px; margin: 0 0 10px; }
    .mx-user-patients a { display: block; font-size: 14px; white-space: nowrap; max-width: 220px; overflow: hidden; text-overflow: ellipsis; }
    .mx-user-more { font-size: 13px; font-weight: 700; }
</style>
@endpush

@section('content')
<div class="mx-card">
    @if ($total === 0)
        <p class="mx-muted" style="margin:0">You haven't added any users yet. Add family members, carers and doctors, then choose which patients each of them can open.</p>
    @else
        <form method="get" action="{{ route('medixa.users.index') }}" class="mx-ufilter" role="search" aria-label="Filter users">
            <div class="mx-field mx-ufilter-q">
                <label for="uf-q">Search</label>
                <input type="search" id="uf-q" name="q" value="{{ $filters['q'] }}" placeholder="Name or email">
            </div>
            <div class="mx-field">
                <label for="uf-role">Role</label>
                <select id="uf-role" name="role">
                    <option value="">All roles</option>
                    @foreach ($roles as $value => $label)
                        <option value="{{ $value }}" @selected($filters['role'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="mx-field">
                <label for="uf-edit">Edit Profile</label>
                <select id="uf-edit" name="edit">
                    <option value="">Any</option>
                    <option value="yes" @selected($filters['edit'] === 'yes')>Yes</option>
                    <option value="no" @selected($filters['edit'] === 'no')>No</option>
                </select>
            </div>
            <div class="mx-field">
                <label for="uf-status">Status</label>
                <select id="uf-status" name="status">
                    <option value="">Any</option>
                    <option value="active" @selected($filters['status'] === 'active')>Active</option>
                    <option value="pending" @selected($filters['status'] === 'pending')>Invite pending</option>
                </select>
            </div>
            <div class="mx-field mx-ufilter-patient">
                <label for="uf-patient">Has patient</label>
                <input type="search" id="uf-patient" name="patient" value="{{ $filters['patient'] }}" placeholder="Patient name">
            </div>
            <div class="mx-ufilter-actions">
                <button type="submit" class="mx-btn mx-btn-primary">Filter</button>
                @if ($filtered)
                    <a href="{{ route('medixa.users.index') }}" class="mx-btn mx-btn-soft">Clear</a>
                @endif
            </div>
        </form>

        <p class="mx-muted mx-users-summary">
            @if ($users->total() === 0)
                No users match these filters.
            @elseif ($filtered)
                {{ number_format($users->total()) }} of {{ number_format($total) }} {{ \Illuminate\Support\Str::plural('user', $total) }} match.
            @else
                {{ number_format($total) }} {{ \Illuminate\Support\Str::plural('user', $total) }}.
            @endif
            @if ($users->lastPage() > 1)
                Showing {{ $users->firstItem() }}–{{ $users->lastItem() }}.
            @endif
        </p>

        @if ($users->isNotEmpty())
        <div class="mx-table-wrap">
        <table class="mx-table">
            <thead>
                <tr><th>Name</th><th>Email</th><th>Role</th><th>Edit Profile</th><th>Patients</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
            @foreach ($users as $user)
                @php($invitation = $invitations->get($user->id))
                <tr>
                    <td><strong>{{ $user->name }}</strong></td>
                    <td>{{ $user->email }}</td>
                    <td><span class="mx-badge">{{ $roles[$user->care_role] ?? ucfirst((string) $user->care_role) }}</span></td>
                    <td>{{ $user->can_edit ? 'Yes' : 'No' }}</td>
                    <td class="mx-user-patients">
                        @forelse ($user->assignedPatients as $patient)
                            <a href="{{ route('medixa.patients.show', $patient) }}#access" title="{{ $patient->full_name }}">{{ $patient->full_name }}</a>
                        @empty
                            <span class="mx-muted">None</span>
                        @endforelse
                        @if ($user->assigned_patients_count > $rowPatients)
                            <a href="{{ route('medixa.users.edit', $user) }}" class="mx-user-more">+ {{ number_format($user->assigned_patients_count - $rowPatients) }} more</a>
                        @endif
                    </td>
                    <td>
                        @if ($invitation)
                            <span class="mx-badge mx-badge-warn">{{ $invitation->isExpired() ? 'Invite expired' : 'Pending' }}</span>
                        @else
                            <span class="mx-badge mx-badge-ok">Active</span>
                        @endif
                    </td>
                    <td>
                        <div class="mx-user-actions">
                            <a href="{{ route('medixa.users.edit', $user) }}" class="mx-btn mx-btn-soft mx-btn-sm">Edit</a>
                            @if ($invitation)
                                <form method="post" action="{{ route('medixa.users.resend', $user) }}">
                                    @csrf
                                    <button type="submit" class="mx-btn mx-btn-soft mx-btn-sm">Resend invite</button>
                                </form>
                                <form method="post" action="{{ route('medixa.users.destroy', $user) }}" onsubmit="return confirm('Cancel the invitation to {{ e($user->email) }}?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="mx-btn mx-btn-danger mx-btn-sm">Cancel invite</button>
                                </form>
                            @else
                                <form method="post" action="{{ route('medixa.users.destroy', $user) }}" onsubmit="return confirm('Remove {{ e($user->name) }}? They lose access to all your patients. Their past care notes stay.')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="mx-btn mx-btn-danger mx-btn-sm">Remove</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        </div>
        <div style="margin-top:12px">{{ $users->links('medixa.partials.pagination') }}</div>
        @endif
    @endif
</div>
@endsection
