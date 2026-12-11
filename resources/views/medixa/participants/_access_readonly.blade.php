{{--
    Access & Permissions (Authorised Users), read-only: what every user with access to the patient
    sees (the owner gets the editable _access panel). Expects $participant (with owner) and $users
    (assigned users). The owner row comes first.
--}}
<div class="mx-card" id="access">
    <div class="mx-sec-head">
        <h2>Access &amp; Permissions <span class="mx-sec-count">(Authorised Users)</span></h2>
    </div>
    <p class="mx-muted mx-sec-desc">Who can open {{ $participant->first_name }}'s profile. Only the owner can change this.</p>
    <div style="overflow-x:auto">
    <table class="mx-table" data-access-readonly>
        <thead><tr><th>User</th><th>Email</th><th>Role</th><th>Edit Profile</th></tr></thead>
        <tbody>
        @if ($participant->owner)
            <tr>
                <td><strong>{{ $participant->owner->name }}</strong></td>
                <td>{{ $participant->owner->email }}</td>
                <td><span class="mx-badge">Owner</span></td>
                <td>Yes</td>
            </tr>
        @endif
        @foreach ($users as $u)
            <tr>
                <td><strong>{{ $u->name }}</strong>@if ((int) $u->id === (int) auth()->id()) <span class="mx-muted">(you)</span>@endif</td>
                <td>{{ $u->email }}</td>
                <td>{{ $u->careRoleLabel() ?? '—' }}</td>
                <td>{{ $u->can_edit ? 'Yes' : 'No' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
</div>
