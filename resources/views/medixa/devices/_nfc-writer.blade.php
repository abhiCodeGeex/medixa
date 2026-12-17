{{--
    Web NFC writer. Buttons with data-nfc-write="<url>" (and optional data-nfc-name) write one URL record.
    Shown only when 'NDEFReader' in window (Chrome on Android, over HTTPS or localhost); elements with
    data-nfc-supported / data-nfc-unsupported are toggled. Needs #mx-nfc-status and optional #mx-nfc-lock.
--}}
<style>[data-nfc-supported][hidden], [data-nfc-unsupported][hidden], #mx-nfc-status[hidden] { display: none !important; }</style>
<script>
(function () {
    var supported = 'NDEFReader' in window;
    document.querySelectorAll('[data-nfc-supported]').forEach(function (el) { el.hidden = !supported; });
    document.querySelectorAll('[data-nfc-unsupported]').forEach(function (el) { el.hidden = supported; });
    if (!supported) return;

    var statusEl = document.getElementById('mx-nfc-status');
    var lockEl = document.getElementById('mx-nfc-lock');
    var busy = false;

    function say(message, kind) {
        if (!statusEl) { return; }
        statusEl.hidden = false;
        statusEl.textContent = message;
        statusEl.style.borderLeftColor = kind === 'error' ? '#b42318' : (kind === 'ok' ? '#146c43' : '#0B52CC');
    }

    function explain(err) {
        switch (err && err.name) {
            case 'NotAllowedError': return 'NFC permission was denied. Allow NFC for this site in Chrome settings and try again.';
            case 'NotSupportedError': return 'This tag cannot be written (not NDEF-formatted, read-only or unsupported). Use an NTAG213/215 tag.';
            case 'NotReadableError': return 'NFC is turned off or busy. Turn on NFC in your phone settings and try again.';
            case 'AbortError': return 'Writing was cancelled.';
            case 'NetworkError': return 'The tag moved away before writing finished. Hold it still against the phone and try again.';
            case 'InvalidStateError': return 'Another NFC operation is in progress. Wait a moment and try again.';
            default: return 'Could not write the tag: ' + ((err && err.message) || 'unknown error') + '.';
        }
    }

    document.querySelectorAll('[data-nfc-write]').forEach(function (btn) {
        btn.addEventListener('click', async function () {
            if (busy) { return; }
            var url = btn.getAttribute('data-nfc-write');
            var name = btn.getAttribute('data-nfc-name') || 'this patient';
            var lock = !!(lockEl && lockEl.checked);

            if (lock && !(await window.mxConfirm('Lock the tag for ' + name + ' after writing?\n\nThis is PERMANENT: the tag can never be rewritten, even if the ID is replaced later.', { ok: 'Lock tag', danger: true }))) {
                return;
            }

            busy = true;
            btn.disabled = true;
            if (statusEl && statusEl.scrollIntoView) { statusEl.hidden = false; statusEl.scrollIntoView({ block: 'nearest' }); }
            say('Hold the NFC tag against the back of your phone to write the ID for ' + name + '...', 'info');

            try {
                var ndef = new NDEFReader();
                await ndef.write({ records: [{ recordType: 'url', data: url }] });
                if (lock) {
                    say('Written. Keep holding the tag to lock it...', 'info');
                    await ndef.makeReadOnly();
                    say('Done: tag written and locked for ' + name + '. Tap it with a phone to test.', 'ok');
                } else {
                    say('Done: tag written for ' + name + '. Tap it with a phone to test.', 'ok');
                }
            } catch (err) {
                say(explain(err), 'error');
            } finally {
                busy = false;
                btn.disabled = false;
            }
        });
    });
})();
</script>
