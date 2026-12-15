{{-- Styles + script of entry cards and section pop-ups (profile and entry list page). Include once. --}}
@push('styles')
<style>
    .mx-entries { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 8px; margin: 0 0 10px; }
    .mx-entries.is-list { grid-template-columns: 1fr; }
    .mx-entry { display: flex; gap: 8px; align-items: flex-start; background: #fff; border: 1px solid #DCE5EE; border-radius: 8px; padding: 10px 12px; min-width: 0; }
    .mx-entry-main { flex: 1; min-width: 0; }
    .mx-entry-title { margin: 0 0 3px; font-size: 14px; font-weight: 700; color: #0E1A33; overflow-wrap: anywhere; }
    .mx-entry-row { font-size: 13px; color: #1F2E3E; overflow-wrap: anywhere; margin-top: 1px; }
    .mx-entry-row span { color: #5B6B7C; }
    .mx-entry-meta { margin: 6px 0 0; font-size: 11.5px; color: #6A7A8B; }
    .mx-entry-actions { display: flex; gap: 2px; flex: none; }
    .mx-entry-actions form { margin: 0; }
    .mx-entry .mxo-iconbtn, .mx-entry-actions .mxo-iconbtn { width: 28px; height: 28px; display: inline-grid; place-items: center; border: 0; border-radius: 6px; background: transparent; color: #D3272F; cursor: pointer; padding: 0; }
    .mx-entry .mx-entry-edit { color: #1556B8; }
    .mx-entry .mxo-iconbtn:hover { background: #EEF4FA; }
    .mx-entries-more { display: inline-flex; align-items: center; gap: 4px; font-size: 13px; font-weight: 600; color: #1556B8; text-decoration: none; padding: 4px 10px; border: 1px solid #C8D8EA; border-radius: 6px; background: #F4F8FC; }
    .mx-entries-more:hover { background: #E6F0FA; }
    .mx-entries-empty { margin: 0 0 10px; color: #6A7A8B; font-size: 13.5px; }
    .mx-section-fields { margin: 4px 0 10px; }
    .mx-section-fields dl { display: grid; grid-template-columns: minmax(140px, 220px) 1fr; gap: 6px 14px; margin: 0; font-size: 13.5px; }
    .mx-section-fields dt { color: #5B6B7C; }
    .mx-section-fields dd { margin: 0; color: #1F2E3E; overflow-wrap: anywhere; }
    .mx-srow-foot { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
    .mx-srow-foot form { margin: 0; }

    .mx-modal { border: 0; border-radius: 12px; padding: 0; width: min(620px, calc(100vw - 24px)); max-height: calc(100vh - 40px); box-shadow: 0 24px 60px rgba(9, 40, 80, .28); color: #1F2E3E; }
    .mx-modal::backdrop { background: rgba(10, 30, 55, .45); }
    .mx-modal-form { padding: 18px 20px; margin: 0; }
    .mx-modal-head { display: flex; justify-content: space-between; align-items: center; gap: 10px; }
    .mx-modal-head h2 { margin: 0; font-size: 18px; color: #0E1A33; }
    .mx-modal-x { border: 0; background: none; font-size: 26px; line-height: 1; color: #5B6B7C; cursor: pointer; padding: 0 4px; }
    .mx-modal-sub { margin: 2px 0 14px; color: #6A7A8B; font-size: 13px; }
    .mx-modal-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0 14px; }
    .mx-modal-grid .mx-field-wide { grid-column: 1 / -1; }
    .mx-modal-grid .mx-field { margin-bottom: 12px; }
    .mx-modal-grid textarea { min-height: 76px; }
    .mx-modal-foot { display: flex; justify-content: flex-end; gap: 8px; margin-top: 6px; }
    .mx-entry-check { display: flex !important; gap: 8px; align-items: center; font-weight: 500 !important; }
    .mx-entry-check input[type=checkbox] { margin: 0; }
    .mx-entry-error { margin: 4px 0 0; color: #B42318; font-size: 12.5px; }
    .mx-modal .mx-errors { margin: 0 0 12px; }
    @media (max-width: 600px) {
        .mx-modal-grid { grid-template-columns: 1fr; }
        .mx-section-fields dl { grid-template-columns: 1fr; gap: 2px; }
        .mx-section-fields dd { margin-bottom: 6px; }
    }
</style>
@endpush

@push('scripts')
<script>
    (function () {
        function openModal(d) { if (d.showModal) { d.showModal(); } else { d.setAttribute('open', ''); } var f = d.querySelector('input:not([type=hidden]),select,textarea'); if (f) { f.focus(); } }
        function closeModal(d) { if (d.close) { d.close(); } else { d.removeAttribute('open'); } }

        document.querySelectorAll('dialog.mx-modal').forEach(function (d) {
            d.querySelectorAll('[data-modal-close]').forEach(function (b) { b.addEventListener('click', function () { closeModal(d); }); });
            d.addEventListener('click', function (e) { if (e.target === d) { closeModal(d); } }); // backdrop
            if (d.hasAttribute('data-open-on-load')) { openModal(d); }
        });

        function fill(d, values) {
            d.querySelectorAll('.mx-entry-error').forEach(function (p) { p.remove(); });
            d.querySelectorAll('.mx-errors').forEach(function (p) { p.remove(); });
            d.querySelectorAll('[data-entry-field]').forEach(function (el) {
                var v = values ? values[el.getAttribute('data-entry-field')] : null;
                if (el.type === 'checkbox') { el.checked = !!v; } else { el.value = v == null ? '' : v; }
            });
        }

        // "Add" buttons: empty form, posts a new entry.
        document.querySelectorAll('[data-entry-add]').forEach(function (b) {
            b.addEventListener('click', function (e) {
                var d = document.querySelector('[data-entry-modal="' + b.getAttribute('data-entry-add') + '"]');
                if (!d) { return; }
                e.preventDefault();
                var form = d.querySelector('form');
                form.action = d.getAttribute('data-store-url');
                form.querySelector('[data-entry-method]').value = 'POST';
                d.querySelector('[data-entry-title]').textContent = b.getAttribute('data-title') || d.getAttribute('data-add-title');
                var start = null;
                try { start = JSON.parse(b.getAttribute('data-values') || 'null'); } catch (err) {}
                fill(d, start);
                openModal(d);
            });
        });

        // Edit buttons: the same form, filled in, saved over the entry.
        document.querySelectorAll('[data-entry-edit]').forEach(function (b) {
            b.addEventListener('click', function (e) {
                var d = document.querySelector('[data-entry-modal="' + b.getAttribute('data-entry-edit') + '"]');
                if (!d) { return; }
                e.preventDefault();
                var form = d.querySelector('form');
                form.action = b.getAttribute('data-action');
                form.querySelector('[data-entry-method]').value = 'PUT';
                d.querySelector('[data-entry-title]').textContent = b.getAttribute('data-title') || d.getAttribute('data-edit-title');
                var values = {};
                try { values = JSON.parse(b.getAttribute('data-values') || '{}'); } catch (err) {}
                fill(d, values);
                openModal(d);
            });
        });

        // Section fields ("Edit details"): open their pop-up.
        document.querySelectorAll('[data-fields-open]').forEach(function (b) {
            b.addEventListener('click', function (e) {
                var d = document.getElementById('fields-modal-' + b.getAttribute('data-fields-open'));
                if (!d) { return; }
                e.preventDefault();
                openModal(d);
            });
        });

        // Delete / clear: ask first.
        document.querySelectorAll('form[data-confirm]').forEach(function (f) {
            f.addEventListener('submit', function (e) { if (!window.confirm(f.getAttribute('data-confirm'))) { e.preventDefault(); } });
        });
    })();
</script>
@endpush
