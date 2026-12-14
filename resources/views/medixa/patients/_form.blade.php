{{-- Patient details form fields. Expects $patient, $users (owner's users), $assigned (ids). --}}
<div class="mx-grid-2">
    <div class="mx-field">
        <label for="first_name">First name</label>
        <input type="text" id="first_name" name="first_name" maxlength="100" required value="{{ old('first_name', $patient->first_name) }}">
    </div>
    <div class="mx-field">
        <label for="last_name">Last name</label>
        <input type="text" id="last_name" name="last_name" maxlength="100" required value="{{ old('last_name', $patient->last_name) }}">
    </div>
    <div class="mx-field">
        <label for="date_of_birth">Date of birth</label>
        <input type="date" id="date_of_birth" name="date_of_birth" value="{{ old('date_of_birth', $patient->date_of_birth?->format('Y-m-d')) }}">
    </div>
    <div class="mx-field">
        <label for="photo_expires_at">Photo expiry</label>
        <input type="date" id="photo_expires_at" name="photo_expires_at" value="{{ old('photo_expires_at', $patient->photo_expires_at?->format('Y-m-d')) }}">
    </div>
    <div class="mx-field">
        <label for="status">Status</label>
        <select id="status" name="status">
            @foreach (config('medixa.statuses') as $value => $label)
                <option value="{{ $value }}" @selected(old('status', $patient->status) === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="mx-field">
        <label for="id_type">ID type</label>
        <select id="id_type" name="id_type">
            @foreach (config('medixa.id_types') as $value => $label)
                <option value="{{ $value }}" @selected(old('id_type', $patient->id_type) === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
</div>

@push('styles')
<style>
    .mx-check-list { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 8px; margin: 6px 0 0; }
    .mx-check-list label { display: flex; gap: 8px; align-items: flex-start; font-weight: 500; padding: 8px 10px; border: 1px solid var(--mx-line); border-radius: 10px; margin: 0; cursor: pointer; }
    .mx-check-list label:has(input:checked) { border-color: var(--mx-blue); background: #EEF4FE; }
    .mx-check-list small { display: block; color: var(--mx-muted); font-weight: 400; }
</style>
@endpush
<div class="mx-field">
    <label>Users who can access this patient</label>
    @if ($users->isEmpty())
        <p class="mx-muted" style="margin:0">You have no users yet. <a href="{{ route('medixa.users.create') }}">+ New user</a></p>
    @else
        @php($checked = array_map('intval', (array) old('users', $assigned)))
        <div class="mx-check-list">
            @foreach ($users as $u)
                <label>
                    <input type="checkbox" name="users[]" value="{{ $u->id }}" @checked(in_array($u->id, $checked, true))>
                    <span>{{ $u->name }} <small>{{ $u->email }} · {{ $u->careRoleLabel() }}{{ $u->can_edit ? ' · Edit Profile' : '' }}</small></span>
                </label>
            @endforeach
        </div>
        <p class="mx-muted" style="font-size:13px;margin:6px 0 0">Each user keeps their own role and Edit Profile (set on the Users page). Need someone else? <a href="{{ route('medixa.users.create') }}">+ New user</a></p>
    @endif
</div>
