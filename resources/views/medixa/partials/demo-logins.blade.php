{{--
    One-tap demo accounts for testing (config medixa.demo_logins / MEDIXA_DEMO_LOGINS). Fills the page's
    email + password fields; the person still presses Log in. Pass $accounts = [[label, email], ...].
--}}
@if (config('medixa.demo_logins'))
<div class="mx-demo-logins" style="margin-top:18px;padding:12px 14px;border:1px dashed #A9C1D2;border-radius:12px;background:#F8FBFD;font-family:inherit">
    <div style="font-weight:700;font-size:13px;color:#102C3F">Demo logins</div>
    <div style="font-size:12px;color:#5F7383;margin:2px 0 10px">Fills in the form (password "password"). Testing only.</div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        @foreach ($accounts as [$label, $email])
            <button type="button" data-demo-email="{{ $email }}"
                    style="flex:1 1 auto;min-width:72px;padding:8px 12px;border:1px solid #C9D8E3;border-radius:999px;background:#fff;color:#0B52CC;font-weight:700;font-size:13px;cursor:pointer">
                {{ $label }}
            </button>
        @endforeach
    </div>
</div>
<script>
    document.querySelectorAll('[data-demo-email]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var form = btn.closest('form') || document;
            var root = btn.closest('.fi-simple-main, .mx-card, main') || document;
            var email = root.querySelector('input[type=email]') || document.querySelector('input[type=email]');
            var pass = root.querySelector('input[type=password]') || document.querySelector('input[type=password]');
            [[email, btn.dataset.demoEmail], [pass, 'password']].forEach(function (pair) {
                if (!pair[0]) return;
                pair[0].value = pair[1];
                // Livewire (admin) listens to input/change events.
                pair[0].dispatchEvent(new Event('input', { bubbles: true }));
                pair[0].dispatchEvent(new Event('change', { bubbles: true }));
            });
        });
    });
</script>
@endif
