{{--
    Access & Permissions (Authorised Users) panel, owner only (spec 6c). Expects $participant,
    $users (assigned), $available (owner's users not assigned), $roles. Role and Edit Profile are
    on the user, so a change applies to all of that user's patients.
--}}
@push('styles')
<style>
    .mx-access-table { width: 100%; border-collapse: collapse; }
    .mx-access-table th, .mx-access-table td { padding: 10px 8px; border-bottom: 1px solid var(--mx-line); text-align: left; vertical-align: middle; }
    .mx-access-table thead th { font-size: 12px; font-weight: 700; color: var(--mx-muted); text-transform: uppercase; letter-spacing: .04em; background: #F8FBFD; }
    .mx-access-table tbody tr:last-child td { border-bottom: 0; }
    .mx-access-table select { min-width: 130px; margin: 0; }
    .mx-access-table input[type=checkbox] { width: 20px; height: 20px; accent-color: var(--mx-blue); }
    .mx-access-user small { display: block; color: var(--mx-muted); }
    .mx-access-actions { display: flex; gap: 6px; justify-content: flex-end; }
    .mx-access-add { margin-top: 16px; padding-top: 16px; border-top: 1px solid var(--mx-line); }
    .mx-access-add summary { cursor: pointer; display: inline-flex; list-style: none; }
    .mx-access-add summary::-webkit-details-marker { display: none; }
    .mx-access-forms { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 280px), 1fr)); gap: 16px; margin-top: 14px; }
    .mx-access-forms form { border: 1px solid var(--mx-line); border-radius: 12px; padding: 14px; background: #FBFDFE; }
    .mx-access-forms h3 { margin: 0 0 10px; font-size: 15px; }
    .mx-table-wrap { overflow-x: auto; }
    #access { container-type: inline-size; }
    @container (max-width: 560px) {
        .mx-access-table thead { display: none; }
        .mx-access-table, .mx-access-table tbody { display: block; }
        .mx-access-table tr { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 10px 12px; align-items: center; padding: 12px 0; border-bottom: 1px solid var(--mx-line); }
        .mx-access-table tbody tr:last-child { border-bottom: 0; }
        .mx-access-table td { display: block; padding: 0; border: 0; }
        .mx-access-table td.mx-access-user { grid-column: 1 / -1; }
        .mx-access-table select { width: 100%; min-width: 0; }
        .mx-access-table td[data-label] { display: flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 600; white-space: nowrap; }
        .mx-access-table td[data-label]::before { content: attr(data-label); color: var(--mx-muted); }
        .mx-access-table td.mx-access-act { grid-column: 1 / -1; }
        .mx-access-actions { justify-content: flex-start; }
        .mx-table-wrap { overflow: visible; }
    }
    .mx-access-user { overflow-wrap: anywhere; }
    </style>
@endpush

<div class="mx-card" id="access">
    <div class="mx-sec-head">
        <h2>Access &amp; Permissions <span class="mx-sec-count">(Authorised Users)</span></h2>
    </div>
    <p class="mx-muted mx-sec-desc">Who can open {{ $participant->first_name }}'s profile, their role and whether they may edit it.
        Role and Edit Profile apply to all of this user's patients.</p>

    @if ($users->isEmpty())
        <p class="mx-muted" style="margin:0">Only you can open this patient. Add an authorised user below.</p>
    @else
        <div class="mx-table-wrap">
        <table class="mx-access-table">
            <thead><tr><th>User</th><th>Role</th><th>Edit Profile</th><th style="text-align:right">Actions</th></tr></thead>
            <tbody>
            @foreach ($users as $u)
                @php($formId = 'access-'.$u->id)
                <tr>
                    <td class="mx-access-user"><strong>{{ $u->name }}</strong><small>{{ $u->email }}</small></td>
                    <td data-label="Role">
                        <select name="role" form="{{ $formId }}" aria-label="Role of {{ $u->name }}">
                            @foreach ($roles as $value => $label)
                                <option value="{{ $value }}" @selected($u->care_role === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td data-label="Edit Profile">
                        <input type="hidden" name="can_edit" value="0" form="{{ $formId }}">
                        <input type="checkbox" name="can_edit" value="1" form="{{ $formId }}" @checked($u->can_edit) aria-label="Edit Profile for {{ $u->name }}">
                    </td>
                    <td class="mx-access-act">
                        <div class="mx-access-actions">
                            <form method="post" id="{{ $formId }}" action="{{ route('medixa.participants.access.update', [$participant, $u->id]) }}">
                                @csrf @method('PUT')
                                <button type="submit" class="mx-btn mx-btn-soft mx-btn-sm">Save</button>
                            </form>
                            <form method="post" action="{{ route('medixa.participants.access.destroy', [$participant, $u->id]) }}"
                                  onsubmit="return confirm('Remove {{ e($u->name) }} from {{ e($participant->full_name) }}? They stay one of your users.');">
                                @csrf @method('DELETE')
                                <button type="submit" class="mx-btn mx-btn-danger mx-btn-sm">Remove</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        </div>
    @endif

    <details class="mx-access-add" @if ($errors->has('email') || $errors->has('user_id')) open @endif>
        <summary class="mx-btn mx-btn-primary mx-btn-sm">+ Add Authorised User</summary>
        <div class="mx-access-forms">
            @if ($available->isNotEmpty())
                <form method="post" action="{{ route('medixa.participants.access.store', $participant) }}">
                    @csrf
                    <h3>One of your users</h3>
                    <div class="mx-field">
                        <label for="access-user">User</label>
                        <select id="access-user" name="user_id" required data-access-pick>
                            <option value="">Choose…</option>
                            @foreach ($available as $u)
                                <option value="{{ $u->id }}" data-role="{{ $u->care_role }}" data-edit="{{ $u->can_edit ? 1 : 0 }}">{{ $u->name }} ({{ $u->email }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mx-field">
                        <label for="access-user-role">Role</label>
                        <select id="access-user-role" name="role" required>
                            @foreach ($roles as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                        </select>
                    </div>
                    <div class="mx-field">
                        <label style="display:flex;gap:8px;align-items:center;font-weight:500">
                            <input type="hidden" name="can_edit" value="0">
                            <input type="checkbox" id="access-user-edit" name="can_edit" value="1"> Edit Profile
                        </label>
                    </div>
                    <button type="submit" class="mx-btn mx-btn-primary mx-btn-sm">Add user</button>
                </form>
            @endif
            <form method="post" action="{{ route('medixa.participants.access.store', $participant) }}">
                @csrf
                <h3>Invite a new user</h3>
                <div class="mx-field">
                    <label for="access-name">Name</label>
                    <input type="text" id="access-name" name="name" value="{{ old('name') }}" required maxlength="255">
                </div>
                <div class="mx-field">
                    <label for="access-email">Email</label>
                    <input type="email" id="access-email" name="email" value="{{ old('email') }}" required maxlength="255">
                </div>
                <div class="mx-field">
                    <label for="access-new-role">Role</label>
                    <select id="access-new-role" name="role" required>
                        @foreach ($roles as $value => $label)<option value="{{ $value }}" @selected(old('role', 'carer') === $value)>{{ $label }}</option>@endforeach
                    </select>
                </div>
                <div class="mx-field">
                    <label style="display:flex;gap:8px;align-items:center;font-weight:500">
                        <input type="hidden" name="can_edit" value="0">
                        <input type="checkbox" name="can_edit" value="1" @checked(old('can_edit'))> Edit Profile
                    </label>
                </div>
                <button type="submit" class="mx-btn mx-btn-primary mx-btn-sm">Send invitation</button>
                <p class="mx-muted" style="font-size:13px;margin:8px 0 0">They become one of your users, with access to this patient.</p>
            </form>
        </div>
    </details>
</div>

@push('scripts')
<script>
    (function () {
        var pick = document.querySelector('[data-access-pick]');
        if (!pick) { return; }
        pick.addEventListener('change', function () {
            var option = pick.options[pick.selectedIndex];
            if (!option || !option.value) { return; }
            var role = document.getElementById('access-user-role');
            if (option.dataset.role) { role.value = option.dataset.role; }
            document.getElementById('access-user-edit').checked = option.dataset.edit === '1';
        });
    })();
</script>
@endpush
