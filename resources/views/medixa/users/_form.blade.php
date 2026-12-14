{{-- Shared by users/create and users/edit. $user, $selected (patient options), $patientTotal, $roles; $isNew. --}}
@push('styles')
<style>
    .mx-pick [hidden] { display: none !important; }
    .mx-pick { border: 1px solid var(--mx-line); border-radius: 12px; padding: 12px; margin-top: 6px; background: #fff; }
    .mx-pick-head { display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 8px; }
    .mx-pick-count { font-size: 13px; font-weight: 700; color: var(--mx-navy); }
    .mx-pick-link { background: none; border: 0; padding: 0; color: var(--mx-danger); font-weight: 700; font-size: 13px; cursor: pointer; }
    .mx-pick-chips { list-style: none; margin: 0 0 12px; padding: 0; display: flex; flex-wrap: wrap; gap: 6px; max-height: 132px; overflow-y: auto; }
    .mx-pick-chip { display: inline-flex; align-items: center; gap: 4px; background: #EEF4FE; border: 1px solid #C9DBFB; color: var(--mx-navy); border-radius: 999px; padding: 3px 4px 3px 12px; font-size: 13px; font-weight: 600; max-width: 100%; }
    .mx-pick-chip span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .mx-pick-chip button { border: 0; background: none; cursor: pointer; font-size: 17px; line-height: 1; color: var(--mx-muted); width: 24px; height: 24px; border-radius: 50%; flex: none; }
    .mx-pick-chip button:hover { background: #D9E6FB; color: var(--mx-danger); }
    .mx-pick-none { font-size: 13px; }
    .mx-pick-bar { display: flex; gap: 8px; align-items: center; }
    .mx-pick-bar input[type=search] { flex: 1; min-width: 0; width: auto; }
    .mx-pick-bar .mx-btn { white-space: nowrap; }
    .mx-pick-results { margin-top: 8px; max-height: 300px; overflow-y: auto; border: 1px solid var(--mx-line); border-radius: 10px; }
    .mx-pick .mx-pick-row { display: flex; align-items: center; gap: 10px; padding: 9px 12px; margin: 0; font-weight: 500; cursor: pointer; border-bottom: 1px solid #EEF3F7; }
    .mx-pick .mx-pick-row:last-child { border-bottom: 0; }
    .mx-pick .mx-pick-row:hover { background: #F5F9FC; }
    .mx-pick .mx-pick-row:has(input:checked) { background: #EEF4FE; }
    .mx-pick-name { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .mx-pick-dob { font-size: 13px; white-space: nowrap; }
    .mx-pick-msg { margin: 0; padding: 14px 12px; font-size: 14px; }
    .mx-pick-foot { display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-top: 8px; font-size: 13px; min-height: 32px; }
    @media (max-width: 520px) { .mx-pick-bar { flex-wrap: wrap; } .mx-pick-bar .mx-btn { width: 100%; } }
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
    <label for="mx-pick-q">Patients</label>
    @if ($patientTotal === 0)
        <p class="mx-muted" style="margin:0">You have no patients yet. You can assign patients later.</p>
        <input type="hidden" name="patient_ids" value="">
    @else
        {{--
            Patient picker: built for owners with thousands of patients. The selection is shown as
            chips and sent as one field (patient_ids = "4,9,12"); the list below is searched on the
            server 25 at a time (medixa.users.patient-options).
        --}}
        <div class="mx-pick" data-pick data-url="{{ route('medixa.users.patient-options') }}" data-total="{{ $patientTotal }}">
            <input type="hidden" name="patient_ids" value="{{ $selected->pluck('id')->implode(',') }}" data-pick-value>

            <div class="mx-pick-head">
                <span class="mx-pick-count" data-pick-count aria-live="polite">{{ $selected->count() }} of {{ number_format($patientTotal) }} selected</span>
                <button type="button" class="mx-pick-link" data-pick-clear @if ($selected->isEmpty()) hidden @endif>Clear all</button>
            </div>
            <ul class="mx-pick-chips" data-pick-chips aria-label="Selected patients">
                @foreach ($selected as $option)
                    <li class="mx-pick-chip" data-id="{{ $option['id'] }}">
                        <span>{{ $option['name'] }}</span>
                        <button type="button" data-pick-remove="{{ $option['id'] }}" aria-label="Remove {{ $option['name'] }}">&times;</button>
                    </li>
                @endforeach
                <li class="mx-pick-none mx-muted" data-pick-none @if ($selected->isNotEmpty()) hidden @endif>No patients selected yet. Search below and tick the ones this user looks after.</li>
            </ul>

            <div class="mx-pick-bar">
                <input type="search" id="mx-pick-q" placeholder="Search patients by name" autocomplete="off" data-pick-q aria-controls="mx-pick-results">
                <button type="button" class="mx-btn mx-btn-soft mx-btn-sm" data-pick-all>Select all</button>
            </div>
            <div class="mx-pick-results" id="mx-pick-results" data-pick-results role="group" aria-label="Patients">
                <p class="mx-muted mx-pick-msg">Loading patients…</p>
            </div>
            <div class="mx-pick-foot">
                <span class="mx-muted" data-pick-status></span>
                <button type="button" class="mx-btn mx-btn-soft mx-btn-sm" data-pick-more hidden>Show more</button>
            </div>
            <noscript><p class="mx-muted">Turn on JavaScript to choose patients.</p></noscript>
        </div>
    @endif
</div>

@push('scripts')
<script>
(() => {
    const root = document.querySelector('[data-pick]');
    if (!root) return;
    const $ = (s) => root.querySelector(s);
    const value = $('[data-pick-value]'), chips = $('[data-pick-chips]'), none = $('[data-pick-none]');
    const count = $('[data-pick-count]'), clear = $('[data-pick-clear]'), q = $('[data-pick-q]');
    const results = $('[data-pick-results]'), status = $('[data-pick-status]'), more = $('[data-pick-more]'), all = $('[data-pick-all]');
    const total = Number(root.dataset.total), fmt = (n) => Number(n).toLocaleString();

    // id -> name, in the order chosen.
    const selected = new Map();
    chips.querySelectorAll('[data-id]').forEach((li) => selected.set(Number(li.dataset.id), li.querySelector('span').textContent));

    let page = 1, matches = 0, seq = 0, timer = null;

    const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    function sync() {
        value.value = [...selected.keys()].join(',');
        count.textContent = `${fmt(selected.size)} of ${fmt(total)} selected`;
        clear.hidden = selected.size === 0;
        none.hidden = selected.size > 0;
        chips.querySelectorAll('[data-id]').forEach((li) => li.remove());
        const frag = document.createDocumentFragment();
        selected.forEach((name, id) => {
            const li = document.createElement('li');
            li.className = 'mx-pick-chip';
            li.dataset.id = id;
            li.innerHTML = `<span>${esc(name)}</span><button type="button" data-pick-remove="${id}" aria-label="Remove ${esc(name)}">&times;</button>`;
            frag.appendChild(li);
        });
        chips.insertBefore(frag, none);
        results.querySelectorAll('input[type=checkbox]').forEach((cb) => { cb.checked = selected.has(Number(cb.value)); });
    }

    function row(p) {
        const label = document.createElement('label');
        label.className = 'mx-pick-row';
        label.innerHTML = `<input type="checkbox" value="${p.id}"${selected.has(p.id) ? ' checked' : ''}>`
            + `<span class="mx-pick-name">${esc(p.name)}</span>`
            + (p.dob ? `<span class="mx-muted mx-pick-dob">${esc(p.dob)}</span>` : '');
        label.querySelector('input').dataset.name = p.name;
        return label;
    }

    async function load(reset) {
        const mine = ++seq;
        if (reset) { page = 1; }
        more.disabled = true;
        const url = `${root.dataset.url}?q=${encodeURIComponent(q.value.trim())}&page=${page}`;
        let json;
        try {
            const res = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (!res.ok) throw new Error(res.status);
            json = await res.json();
        } catch (e) {
            if (mine === seq) results.innerHTML = '<p class="mx-muted mx-pick-msg">Could not load patients. Try again.</p>';
            return;
        }
        if (mine !== seq) return; // a newer search has started
        if (reset) results.innerHTML = '';
        matches = json.total;
        if (matches === 0) {
            results.innerHTML = `<p class="mx-muted mx-pick-msg">No patients match “${esc(q.value.trim())}”.</p>`;
        } else {
            const frag = document.createDocumentFragment();
            json.data.forEach((p) => frag.appendChild(row(p)));
            results.appendChild(frag);
        }
        const shown = results.querySelectorAll('.mx-pick-row').length;
        status.textContent = matches ? `Showing ${fmt(shown)} of ${fmt(matches)}${q.value.trim() ? ' matching' : ''}` : '';
        more.hidden = !json.next_page;
        more.disabled = false;
        page = json.next_page || page;
        all.hidden = matches === 0;
        all.textContent = q.value.trim() ? `Select all ${fmt(matches)} matching` : `Select all ${fmt(matches)}`;
    }

    results.addEventListener('change', (e) => {
        const cb = e.target.closest('input[type=checkbox]');
        if (!cb) return;
        const id = Number(cb.value);
        cb.checked ? selected.set(id, cb.dataset.name) : selected.delete(id);
        sync();
    });
    chips.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-pick-remove]');
        if (!btn) return;
        selected.delete(Number(btn.dataset.pickRemove));
        sync();
    });
    clear.addEventListener('click', () => { selected.clear(); sync(); });
    more.addEventListener('click', () => load(false));
    q.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(() => load(true), 250); });
    q.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); clearTimeout(timer); load(true); } });
    all.addEventListener('click', async () => {
        all.disabled = true;
        try {
            const res = await fetch(`${root.dataset.url}?all=1&q=${encodeURIComponent(q.value.trim())}`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (!res.ok) throw new Error(res.status);
            (await res.json()).data.forEach((p) => selected.set(p.id, p.name));
            sync();
        } finally {
            all.disabled = false;
        }
    });

    load(true);
})();
</script>
@endpush
