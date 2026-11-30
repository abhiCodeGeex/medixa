{{-- Participant details form fields. Expects $participant. --}}
<div class="mx-grid-2">
    <div class="mx-field">
        <label for="first_name">First name</label>
        <input type="text" id="first_name" name="first_name" maxlength="100" required value="{{ old('first_name', $participant->first_name) }}">
    </div>
    <div class="mx-field">
        <label for="last_name">Last name</label>
        <input type="text" id="last_name" name="last_name" maxlength="100" required value="{{ old('last_name', $participant->last_name) }}">
    </div>
    <div class="mx-field">
        <label for="date_of_birth">Date of birth</label>
        <input type="date" id="date_of_birth" name="date_of_birth" value="{{ old('date_of_birth', $participant->date_of_birth?->format('Y-m-d')) }}">
    </div>
    <div class="mx-field">
        <label for="status">Status</label>
        <select id="status" name="status">
            @foreach (config('medixa.statuses') as $value => $label)
                <option value="{{ $value }}" @selected(old('status', $participant->status) === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="mx-field">
        <label for="id_type">ID type</label>
        <select id="id_type" name="id_type">
            @foreach (config('medixa.id_types') as $value => $label)
                <option value="{{ $value }}" @selected(old('id_type', $participant->id_type) === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
</div>
