{{-- Public "Alert carers" (responders / paramedics). Needs $participant. --}}
<div class="mx-card mx-scan-alert" id="alert-carers" style="margin:18px 0">
    <h2 style="margin-top:0">Need this person's carers?</h2>
    <p class="mx-muted" style="margin-top:0">Send an urgent alert to {{ $participant->first_name }}'s family and support team. In an emergency call 000 first.</p>

    @if ($errors->any())
        <div class="mx-errors" role="alert">
            @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif

    <button type="button" class="mx-btn mx-btn-danger mx-scan-login mx-scan-alert-btn" id="mx-alert-open" style="margin-top:0" @if ($errors->any()) hidden @endif>Alert carers</button>

    <form method="post" action="{{ route('medixa.scan.alert', $participant->scan_token) }}" id="mx-alert-form" @unless ($errors->any()) hidden @endunless>
        @csrf
        <input type="hidden" name="t" value="{{ request()->query('t') === 'nfc' ? 'nfc' : 'qr' }}">
        <input type="hidden" name="latitude" id="mx-alert-lat" value="{{ old('latitude') }}">
        <input type="hidden" name="longitude" id="mx-alert-lng" value="{{ old('longitude') }}">

        <div class="mx-field">
        <label for="mx-alert-message">Message (optional)</label>
        <textarea name="message" id="mx-alert-message" maxlength="500" rows="3" placeholder="e.g. Found at the bus stop on King St, seems confused.">{{ old('message') }}</textarea>
        </div>

        <div style="margin:12px 0;display:flex;gap:10px;align-items:center;flex-wrap:wrap">
            <button type="button" class="mx-btn mx-btn-soft" id="mx-alert-locate">Share my location</button>
            <span id="mx-alert-loc-status" class="mx-muted" role="status"></span>
        </div>

        <button type="submit" class="mx-btn mx-btn-danger mx-scan-login mx-scan-alert-btn" style="margin-top:0">Send alert</button>
    </form>
</div>

<script>
(function () {
    var open = document.getElementById('mx-alert-open');
    var form = document.getElementById('mx-alert-form');
    var locate = document.getElementById('mx-alert-locate');
    var status = document.getElementById('mx-alert-loc-status');
    if (!form) return;
    if (open) open.addEventListener('click', function () { open.hidden = true; form.hidden = false; document.getElementById('mx-alert-message').focus(); });
    if (locate) locate.addEventListener('click', function () {
        if (!navigator.geolocation) { status.textContent = 'Location is not available on this device.'; return; }
        status.textContent = 'Getting location...';
        navigator.geolocation.getCurrentPosition(function (pos) {
            document.getElementById('mx-alert-lat').value = pos.coords.latitude.toFixed(6);
            document.getElementById('mx-alert-lng').value = pos.coords.longitude.toFixed(6);
            status.textContent = 'Location will be shared with the carers.';
        }, function () {
            status.textContent = 'Location was not shared. You can still send the alert.';
        }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 60000 });
    });
})();
</script>
