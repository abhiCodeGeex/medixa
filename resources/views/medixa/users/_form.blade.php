{{-- Shared by users/create and users/edit. $user, $patients, $assigned, $roles; $isNew. --}}
@push('styles')
<style>
    .mx-check-list { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 8px; margin: 6px 0 0; }
    .mx-check-list label { display: flex; gap: 8px; align-items: center; font-weight: 500; padding: 8px 10px; border: 1px solid var(--mx-line); border-radius: 10px; margin: 0; cursor: pointer; }
    .mx-check-list label:has(input:checked) { border-color: var(--mx-blue); background: #EEF4FE; }
    .mx-role-help { font-size: 13px; margin: 6px 0 0; }
</style>
@endpush

@if ($isNew)
    <div class="mx-grid-2">
        <div class="mx-field">
            <label for="name">Name</label>
            <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="255">
        </div>
        <div class="mx-field">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required maxlength="255">
        </div>
    </div>
@elseif ($pending ?? false)
    <div class="mx-field">
        <label for="name">Name</label>
        <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" maxlength="255">
    </div>
@endif

<div class="mx-grid-2">
    <div class="mx-field">
        <label for="role">Role</label>
        <select id="role" name="role" required>
            @foreach ($roles as $value => $label)
                <option value="{{ $value }}" @selected(old('role', $user->care_role) === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <p class="mx-muted mx-role-help">For all the patients you assign to them: they see the sections ticked for this role (Section settings on each patient).</p>
    </div>
    <div class="mx-field">
        <label>Edit Profile</label>
        <label style="display:flex;gap:8px;align-items:center;font-weight:500">
            <input type="hidden" name="can_edit" value="0">
            <input type="checkbox" name="can_edit" value="1" @checked(old('can_edit', $user->can_edit))>
            May add, change and remove information in the sections they see, and update the photo
        </label>
    </div>
</div>

<div class="mx-field">
    <label>Patients</label>
    @if ($patients->isEmpty())
        <p class="mx-muted" style="margin:0">You have no patients yet. You can assign patients later.</p>
    @else
        @php($checked = array_map('intval', (array) old('patients', $assigned)))
        <div class="mx-check-list">
            @foreach ($patients as $patient)
                <label>
                    <input type="checkbox" name="patients[]" value="{{ $patient->id }}" @checked(in_array($patient->id, $checked, true))>
                    {{ $patient->full_name }}
                </label>
            @endforeach
        </div>
    @endif
</div>
