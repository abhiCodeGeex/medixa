@extends('medixa.layouts.app')

@section('title', 'PIN settings')
@section('subheading', $patient->full_name.' — ask for a PIN before the scan page shows anything')

@section('header_actions')
    <a href="{{ route('medixa.patients.show', $patient) }}" class="mx-btn mx-btn-soft">Back to patient</a>
@endsection

@section('content')
<form method="post" action="{{ route('medixa.patients.pin.update', $patient) }}" class="mx-card" style="max-width:640px">
    @csrf
    @method('PUT')

    <p style="margin-top:0">
        Status:
        @if ($patient->scan_pin_enabled && filled($patient->scan_pin))
            <strong>On</strong> — anyone who scans the QR code or wristband must enter the PIN first.
        @else
            <strong>Off</strong> — anyone who scans the ID sees the public information.
        @endif
    </p>

    <div class="mx-field">
        <input type="hidden" name="enabled" value="0">
        <label style="display:flex;gap:8px;align-items:center;font-weight:600">
            <input type="checkbox" name="enabled" value="1" @checked(old('enabled', $patient->scan_pin_enabled))>
            Ask for a PIN on the scan page
        </label>
    </div>

    <div class="mx-grid-2">
        <div class="mx-field">
            <label for="pin">{{ filled($patient->scan_pin) ? 'New PIN' : 'PIN' }}</label>
            <input type="password" id="pin" name="pin" inputmode="numeric" pattern="[0-9]{4,8}" minlength="4" maxlength="8" autocomplete="new-password">
        </div>
        <div class="mx-field">
            <label for="pin_confirmation">Confirm PIN</label>
            <input type="password" id="pin_confirmation" name="pin_confirmation" inputmode="numeric" pattern="[0-9]{4,8}" minlength="4" maxlength="8" autocomplete="new-password">
        </div>
    </div>
    <p class="mx-muted" style="font-size:13px">4 to 8 digits. {{ filled($patient->scan_pin) ? 'Leave blank to keep the current PIN. ' : '' }}A correct PIN unlocks the scan page on that phone for {{ \App\Http\Controllers\Medixa\PatientPinController::UNLOCK_HOURS }} hours; changing the PIN locks it again everywhere.</p>

    <button type="submit" class="mx-btn mx-btn-primary">Save PIN settings</button>
</form>
@endsection
