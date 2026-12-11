@extends('medixa.layouts.app')

@section('title', 'Users')
@section('subheading', 'The people who look after your patients. Each user has one role (Family, Carer or Doctor) and Edit Profile for all the patients you assign to them.')

@section('header_actions')
    <a href="{{ route('medixa.users.create') }}" class="mx-btn mx-btn-primary">+ New user</a>
@endsection

@push('styles')
<style>
    .mx-table-wrap { overflow-x: auto; }
    .mx-user-actions { display: flex; gap: 6px; justify-content: flex-end; flex-wrap: wrap; }
</style>
@endpush

@section('content')
<div class="mx-card">
    @if ($users->isEmpty())
        <p class="mx-muted" style="margin:0">You haven't added any users yet. Add family members, carers and doctors, then choose which patients each of them can open.</p>
    @else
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
                    <td>
                        @forelse ($user->assignedPatients as $patient)
                            <div style="font-size:14px;white-space:nowrap">
                                <a href="{{ route('medixa.participants.show', $patient) }}#access">{{ $patient->full_name }}</a>
                            </div>
                        @empty
                            <span class="mx-muted">None</span>
                        @endforelse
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
    @endif
</div>
@endsection
