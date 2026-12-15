{{--
    Access & Permissions (Authorised Users) card on the owner's patient profile (client mock).
    Expects $patient, $users (assigned), $available (owner's users not assigned), $roles. Role and
    Edit Profile belong to the user, so a change applies to all of that user's patients; changes
    save as soon as they are made (a Save button shows without JavaScript).
--}}
<section class="mxo-panel" id="access" aria-labelledby="access-title">
    <div class="mxo-panel-head">
        <svg width="22" height="22" aria-hidden="true"><use href="#i-users"/></svg>
        <h2 id="access-title">Access &amp; Permissions <span>(Authorised Users)</span></h2>
    </div>
    @if ($users->isEmpty())
        <p class="mxo-empty">Only you can open {{ $patient->first_name }}'s profile. Add an authorised user below.</p>
    @else
        <div class="mxo-ptable-wrap">
        <table class="mxo-ptable">
            <thead><tr><th>User (Email)</th><th>Role</th><th class="c">Edit Profile</th><th class="c">Actions</th></tr></thead>
            <tbody>
            @foreach ($users->take(\App\Services\Medixa\SectionEntries::PREVIEW) as $u)
                @php $formId = 'access-'.$u->id; @endphp
                <tr>
                    <td class="ellip" title="{{ $u->name }} – {{ $u->email }}">{{ $u->email }}</td>
                    <td>
                        <select name="role" form="{{ $formId }}" aria-label="Role of {{ $u->name }}" data-autosave>
                            @foreach ($roles as $value => $label)
                                <option value="{{ $value }}" @selected($u->care_role === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td class="c">
                        <input type="hidden" name="can_edit" value="0" form="{{ $formId }}">
                        <label class="mxo-tick" style="width:auto;justify-content:center"><input type="checkbox" name="can_edit" value="1" form="{{ $formId }}" @checked($u->can_edit) aria-label="Edit Profile for {{ $u->name }}" data-autosave></label>
                    </td>
                    <td class="c">
                        <form method="post" id="{{ $formId }}" action="{{ route('medixa.patients.access.update', [$patient, $u->id]) }}" style="display:inline">
                            @csrf @method('PUT')
                            <button type="submit" class="mxo-btn" data-nojs-save style="height:22px;padding:0 6px">Save</button>
                        </form>
                        <form method="post" action="{{ route('medixa.patients.access.destroy', [$patient, $u->id]) }}" style="display:inline"
                              onsubmit="return confirm('Remove {{ e($u->name) }} from {{ e($patient->full_name) }}? They stay one of your users.');">
                            @csrf @method('DELETE')
                            <button type="submit" class="mxo-iconbtn" aria-label="Remove {{ $u->name }} from this patient" title="Remove from this patient"><svg width="17" height="17" aria-hidden="true"><use href="#i-trash"/></svg></button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        </div>
        @if ($users->count() > \App\Services\Medixa\SectionEntries::PREVIEW && Route::has('medixa.users.index'))
            <p class="mxo-panel-more"><a href="{{ route('medixa.users.index', ['patient' => $patient->full_name]) }}" class="mx-entries-more">+ {{ $users->count() - \App\Services\Medixa\SectionEntries::PREVIEW }} more</a></p>
        @endif
    @endif

    <details class="mxo-add" @if ($errors->has('email') || $errors->has('user_id') || $errors->has('name')) open @endif>
        <summary class="mxo-panel-foot"><span class="mxo-btn-blue"><svg width="14" height="14" aria-hidden="true"><use href="#i-plus"/></svg>Add Authorised User</span></summary>
        <div class="mxo-add-forms">
            <p class="mxo-hint" style="margin:0">Role and Edit Profile apply to all of this user's patients.</p>
            @if ($available->isNotEmpty())
                <form method="post" action="{{ route('medixa.patients.access.store', $patient) }}">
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
                    <div class="mxo-add-row">
                        <div class="mx-field">
                            <label for="access-user-role">Role</label>
                            <select id="access-user-role" name="role" required>
                                @foreach ($roles as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                            </select>
                        </div>
                        <label class="mxo-tick" style="width:auto"><input type="hidden" name="can_edit" value="0"><input type="checkbox" id="access-user-edit" name="can_edit" value="1"> Edit Profile</label>
                    </div>
                    <button type="submit" class="mxo-btn-blue">Add user</button>
                </form>
            @endif
            <form method="post" action="{{ route('medixa.patients.access.store', $patient) }}">
                @csrf
                <h3>Invite a new user</h3>
                <div class="mxo-add-row">
                    <div class="mx-field">
                        <label for="access-name">Name</label>
                        <input type="text" id="access-name" name="name" value="{{ old('name') }}" required maxlength="255">
                    </div>
                    <div class="mx-field">
                        <label for="access-email">Email</label>
                        <input type="email" id="access-email" name="email" value="{{ old('email') }}" required maxlength="255">
                    </div>
                </div>
                <div class="mxo-add-row">
                    <div class="mx-field">
                        <label for="access-new-role">Role</label>
                        <select id="access-new-role" name="role" required>
                            @foreach ($roles as $value => $label)<option value="{{ $value }}" @selected(old('role', 'carer') === $value)>{{ $label }}</option>@endforeach
                        </select>
                    </div>
                    <label class="mxo-tick" style="width:auto"><input type="hidden" name="can_edit" value="0"><input type="checkbox" name="can_edit" value="1" @checked(old('can_edit'))> Edit Profile</label>
                </div>
                <button type="submit" class="mxo-btn-blue">Send invitation</button>
                <p class="mxo-hint">They become one of your users, with access to this patient.</p>
            </form>
        </div>
    </details>
</section>
