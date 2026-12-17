{{-- Styled confirm pop-up in place of the browser's confirm() box.
     - <form data-confirm="Message"> asks before it submits.
     - Optional data-confirm-ok="Delete" sets the button text; otherwise the
       first word of the message is used (Delete, Remove, Clear...).
     - window.mxConfirm(message, {ok, title}) returns Promise<boolean> for scripts. --}}
<dialog class="mx-confirm" id="mx-confirm" aria-labelledby="mx-confirm-title" aria-describedby="mx-confirm-msg">
    <div class="mx-confirm-body">
        <span class="mx-confirm-icon" aria-hidden="true">!</span>
        <div>
            <h2 id="mx-confirm-title">Are you sure?</h2>
            <p id="mx-confirm-msg"></p>
        </div>
    </div>
    <div class="mx-confirm-actions">
        <button type="button" class="mx-confirm-cancel" data-mx-confirm="0">Cancel</button>
        <button type="button" class="mx-confirm-ok" data-mx-confirm="1">Confirm</button>
    </div>
</dialog>
<style>
    .mx-confirm { border: 0; border-radius: 14px; padding: 0; width: min(440px, calc(100vw - 24px)); box-shadow: 0 24px 60px rgba(9, 40, 80, .28); color: #1F2E3E; font: inherit; }
    .mx-confirm::backdrop { background: rgba(10, 30, 55, .45); }
    .mx-confirm[open] { animation: mx-confirm-in .14s ease-out; }
    @keyframes mx-confirm-in { from { opacity: 0; transform: translateY(6px) scale(.98); } to { opacity: 1; transform: none; } }
    .mx-confirm-body { display: flex; gap: 14px; padding: 22px 22px 8px; }
    .mx-confirm-icon { flex: 0 0 40px; height: 40px; border-radius: 50%; display: grid; place-items: center; font-weight: 800; font-size: 20px; background: #FDECEC; color: #C53030; }
    .mx-confirm.is-neutral .mx-confirm-icon { background: #E6F3FA; color: #0B52CC; }
    .mx-confirm h2 { margin: 2px 0 6px; font-size: 17px; color: #0E1A33; }
    .mx-confirm p { margin: 0; font-size: 14px; line-height: 1.5; color: #4A5B6C; white-space: pre-line; overflow-wrap: anywhere; }
    .mx-confirm-actions { display: flex; justify-content: flex-end; gap: 10px; padding: 16px 22px 20px; }
    .mx-confirm-actions button { font: inherit; font-size: 14px; font-weight: 600; border-radius: 8px; padding: 9px 18px; cursor: pointer; border: 1px solid transparent; }
    .mx-confirm-cancel { background: #fff; border-color: #D9E6EF !important; color: #1F2E3E; }
    .mx-confirm-cancel:hover { background: #F5F9FC; }
    .mx-confirm-ok { background: #C53030; color: #fff; }
    .mx-confirm-ok:hover { background: #A52727; }
    .mx-confirm.is-neutral .mx-confirm-ok { background: #0B52CC; }
    .mx-confirm.is-neutral .mx-confirm-ok:hover { background: #0A44A8; }
    .mx-confirm-actions button:focus-visible { outline: 2px solid #0B52CC; outline-offset: 2px; }
</style>
<script>
    (function () {
        if (window.mxConfirm) { return; }
        var dlg = document.getElementById('mx-confirm');
        var msg = document.getElementById('mx-confirm-msg');
        var title = document.getElementById('mx-confirm-title');
        var ok = dlg.querySelector('.mx-confirm-ok');
        var cancel = dlg.querySelector('.mx-confirm-cancel');
        var resolver = null;
        var danger = /^(delete|remove|clear|archive|replace|cancel|turn off|lock)\b/i;

        function finish(value) {
            if (dlg.open) { dlg.close(); }
            if (resolver) { var r = resolver; resolver = null; r(value); }
        }

        window.mxConfirm = function (message, opts) {
            opts = opts || {};
            message = message == null ? '' : String(message);
            var first = (message.match(/^[A-Za-z]+/) || [''])[0];
            var label = opts.ok || (first && !/^cancel$/i.test(first) ? first : (first ? 'Yes, ' + first.toLowerCase() : 'Confirm'));
            if (resolver) { finish(false); }
            msg.textContent = message;
            title.textContent = opts.title || 'Are you sure?';
            ok.textContent = label;
            dlg.classList.toggle('is-neutral', !danger.test(message) && !opts.danger);
            dlg.showModal();
            cancel.focus();
            return new Promise(function (resolve) { resolver = resolve; });
        };

        ok.addEventListener('click', function () { finish(true); });
        cancel.addEventListener('click', function () { finish(false); });
        dlg.addEventListener('cancel', function (e) { e.preventDefault(); finish(false); });
        dlg.addEventListener('click', function (e) { if (e.target === dlg) { finish(false); } });

        // Any form with data-confirm asks in the pop-up before it submits.
        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (!form || !form.matches || !form.matches('form[data-confirm]')) { return; }
            if (form.__mxConfirmed) { form.__mxConfirmed = false; return; }
            e.preventDefault();
            e.stopImmediatePropagation();
            var submitter = e.submitter || null;
            window.mxConfirm(form.getAttribute('data-confirm'), { ok: form.getAttribute('data-confirm-ok') || undefined }).then(function (yes) {
                if (!yes) { return; }
                form.__mxConfirmed = true;
                if (form.requestSubmit) { form.requestSubmit(submitter && submitter.form === form ? submitter : undefined); }
                else { form.__mxConfirmed = false; form.submit(); }
            });
        }, true);
    })();
</script>
