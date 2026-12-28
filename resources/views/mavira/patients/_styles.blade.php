{{-- Styles shared by the patient page and the full profile view (sections, lists, filter). --}}
@pushOnce('styles', 'mx-patient-styles')
<style>
    [data-hidden-badge][hidden] { display: none !important; }
    .mx-sec-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 12px; flex-wrap: wrap; }
    .mx-sec-head h2 { margin: 0; }
    .mx-sec-desc { margin: -6px 0 12px; font-size: 13px; }
    .mx-sec-actions { display: flex; gap: 8px; align-items: center; }
    .mx-sec-count { color: var(--mx-muted); font-weight: 500; }
    .mx-sec-hidden { opacity: .6; background: #F7F9FB; }
    .mx-sec-red { border-left: 4px solid #b42318; }
    .mx-sec-red h2 { color: #b42318; }
    .mx-sec-orange { border-left: 4px solid #c2620a; }
    .mx-sec-orange h2 { color: #b45309; }
    .mx-dl { display: grid; grid-template-columns: minmax(140px, 240px) 1fr; gap: 0 24px; margin: 0; }
    .mx-dl dt, .mx-dl dd { padding: 10px 0; border-bottom: 1px solid #EEF3F7; }
    .mx-dl dt:nth-last-of-type(1), .mx-dl dd:last-of-type { border-bottom: 0; }
    .mx-dl dt { color: var(--mx-muted); font-size: 14px; }
    .mx-dl dd { margin: 0; font-weight: 500; }
    /* pre-line only on the value itself, so Blade's indentation does not push it down a line */
    .mx-dl .mx-val { white-space: pre-line; }
    .mx-files { margin: 0; padding-left: 18px; }
    .mx-items { list-style: none; margin: 0; padding: 0; display: grid; gap: 10px; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); }
    .mx-item { border: 1px solid #E3EBF2; border-radius: 10px; padding: 10px 14px; background: #FBFDFE; }
    .mx-item-title { font-weight: 700; margin-bottom: 4px; }
    .mx-item-row { font-size: 14px; white-space: pre-line; }
    .mx-item-row span { color: var(--mx-muted); }
    .mx-chips { display: flex; gap: 8px; flex-wrap: wrap; }
    /* Section filter (patient page) */
    .mx-filter { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 18px; }
    .mx-filter button { border: 1px solid var(--mx-line); background: #fff; color: var(--mx-navy); border-radius: 999px; padding: 7px 14px; font: inherit; font-size: 13px; font-weight: 600; cursor: pointer; }
    .mx-filter button[aria-pressed="true"] { background: var(--mx-blue); border-color: var(--mx-blue); color: #fff; }
    .mx-filter button:focus-visible { outline: 3px solid rgba(11, 82, 204, .45); outline-offset: 2px; }
    .mx-filter .mx-filter-red { border-color: #F7C7C3; color: #b42318; }
    .mx-filter .mx-filter-orange { border-color: #F9D3A8; color: #b45309; }
    .mx-filter button.mx-filter-red[aria-pressed="true"] { background: #b42318; border-color: #b42318; color: #fff; }
    .mx-filter button.mx-filter-orange[aria-pressed="true"] { background: #b45309; border-color: #b45309; color: #fff; }
    [data-section][hidden] { display: none !important; }
    @media (max-width: 600px) { .mx-dl { grid-template-columns: 1fr; } .mx-dl dd { margin-bottom: 8px; } }
</style>
@endPushOnce
