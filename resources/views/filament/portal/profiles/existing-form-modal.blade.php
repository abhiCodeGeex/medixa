{{--
    An island: clicks inside it (tabs, search, paging, preview, select) re-render only this
    modal instead of the whole profile editor - for a big account the editor alone is a
    ~270 KB render, which every one of those clicks used to repeat. `always: true` keeps it
    in step when the editor does a full render (opening it, closing after a form is applied).
--}}
@island(name: 'existing-forms', always: true)
@if ($this->showExistingFormModal ?? false)
    <div
        class="sl-efm-overlay"
        wire:click.self="closeExistingFormModal"
        role="dialog"
        aria-modal="true"
        aria-label="Use an existing form"
    >
        <div class="sl-efm-dialog" wire:click.stop>
            <div class="sl-efm-header">
                <div class="sl-efm-header-titles">
                    <h2 class="sl-efm-title">Use an existing form</h2>
                    <p class="sl-efm-subtitle">Copy the questions from another code profile or your saved library.</p>
                </div>
                <button type="button" class="sl-efm-close" wire:click="closeExistingFormModal" aria-label="Close">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            </div>

            @if ($this->existingFormApplying)
                <div class="sl-efm-banner sl-efm-banner--busy">
                    <span class="sl-efm-spinner" aria-hidden="true"></span>
                    Applying form to this profile&hellip;
                </div>
            @elseif ($this->existingFormStatus)
                <div class="sl-efm-banner">{{ $this->existingFormStatus }}</div>
            @endif

            @if ($this->showLibraryFormPreview)
                <div class="sl-efm-body">
                    <button type="button" class="sl-efm-back" wire:click="backFromLibraryFormPreview">
                        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg>
                        Back
                    </button>
                    <h3 class="sl-efm-preview-title">Form preview — <span>{{ $this->libraryPreviewTitle }}</span></h3>
                    {{-- Legacy parity: render the ACTUAL form (disabled controls), not a name list. --}}
                    <div class="sl-fp">
                        {!! $this->libraryPreviewHtml !!}
                    </div>
                    <style>
                        .sl-fp { max-height: 55vh; overflow-y: auto; padding: 4px 2px; font: 13px/1.45 Arial, Helvetica, sans-serif; color: #333; }
                        .sl-fp .sl-fp-q { margin: 0 0 12px; }
                        .sl-fp label { display: block; font-weight: 700; font-size: 12.5px; color: #374151; margin: 0 0 3px; }
                        .sl-fp input[type="text"], .sl-fp input[type="date"], .sl-fp input[type="time"],
                        .sl-fp select, .sl-fp textarea {
                            width: 100%; max-width: 420px; box-sizing: border-box; height: 34px; padding: 0 10px;
                            border: 1px solid #d1d5db; border-radius: 7px; background: #fafafa; color: #6b7280; font: inherit;
                        }
                        .sl-fp textarea { height: auto; min-height: 54px; padding: 8px 10px; }
                        .sl-fp .sl-fp-choice { margin: 2px 0; color: #374151; }
                        .sl-fp .sl-fp-choice input { width: auto; height: auto; }
                        .sl-fp .sl-fp-btn {
                            display: block; width: 100%; max-width: 420px; box-sizing: border-box; text-align: center;
                            color: #fff; font-weight: 700; border-radius: 7px; padding: 9px 12px; margin: 4px 0;
                        }
                        .sl-fp .sl-fp-sign {
                            width: 100%; max-width: 420px; box-sizing: border-box; height: 64px; line-height: 64px;
                            text-align: center; border: 1px dashed #c7ccd3; border-radius: 7px; color: #9ca3af; background: #fff;
                        }
                        .sl-fp .sl-fp-grid {
                            width: 100%; max-width: 420px; box-sizing: border-box; padding: 10px 12px;
                            border: 1px solid #d1d5db; border-radius: 7px; color: #6b7280; background: #fafafa;
                        }
                        .sl-fp .sl-fp-html { color: #374151; }
                        .sl-fp .sl-fp-html img { max-width: 100%; height: auto; }
                    </style>
                </div>
            @else
                <div class="sl-efm-tabs" role="tablist">
                    @php
                        $efmTabs = [
                            'existing' => 'Existing code profile',
                            'library' => 'My library',
                            'account' => 'Another account',
                        ];
                    @endphp
                    @foreach ($efmTabs as $tabKey => $tabLabel)
                        <button
                            type="button"
                            role="tab"
                            class="sl-efm-tab {{ ($this->existingFormTab ?? '') === $tabKey ? 'is-active' : '' }}"
                            wire:click="setExistingFormTab('{{ $tabKey }}')"
                        >{{ $tabLabel }}</button>
                    @endforeach
                </div>

                @php
                    // One page of the active tab, queried now (see existingFormListing()).
                    $efm = $this->existingFormListing();
                    $efmShowsList = ($this->existingFormTab ?? '') !== 'account' || $this->showOtherAccountLibrary;
                @endphp

                @if ($efmShowsList)
                    <div class="sl-efm-search">
                        <input
                            type="search"
                            wire:model.live.debounce.350ms="existingFormSearch"
                            placeholder="Search by form name or number"
                            aria-label="Search forms"
                            autocomplete="off"
                        >
                        <span class="sl-efm-count" wire:loading.remove wire:target="existingFormSearch,goToExistingFormPage,setExistingFormTab">
                            @if ($efm['total'] > 0)
                                {{ number_format($efm['from']) }}–{{ number_format($efm['to']) }} of {{ number_format($efm['total']) }}
                            @endif
                        </span>
                        <span class="sl-efm-count" wire:loading wire:target="existingFormSearch,goToExistingFormPage,setExistingFormTab">Loading&hellip;</span>
                    </div>
                @endif

                <div class="sl-efm-body">
                    @if (($this->existingFormTab ?? '') === 'existing')
                        @forelse ($efm['rows'] as $index => $existingForm)
                            <div class="sl-efm-row" wire:key="efm-p-{{ $existingForm['id'] }}">
                                <span class="sl-efm-row-no">{{ $efm['from'] + $index }}</span>
                                <div class="sl-efm-row-main">
                                    <span class="sl-efm-row-title">{{ $existingForm['form_title'] !== '' ? $existingForm['form_title'] : 'Untitled form' }}</span>
                                    <span class="sl-efm-row-meta">Profile #{{ $existingForm['id'] }}</span>
                                </div>
                                <button
                                    type="button"
                                    class="sl-efm-select"
                                    wire:click="selectExistingFormFromProfile({{ (int) $existingForm['id'] }})"
                                    wire:loading.attr="disabled"
                                >Select</button>
                            </div>
                        @empty
                            <p class="sl-efm-empty">{{ trim($this->existingFormSearch) !== '' ? 'No forms match your search.' : 'No other code profiles with forms were found.' }}</p>
                        @endforelse
                    @elseif (($this->existingFormTab ?? '') === 'library')
                        @forelse ($efm['rows'] as $index => $libraryForm)
                            <div class="sl-efm-row" wire:key="efm-l-{{ $libraryForm['form_id'] }}">
                                <span class="sl-efm-row-no">{{ $efm['from'] + $index }}</span>
                                <div class="sl-efm-row-main">
                                    <span class="sl-efm-row-title">{{ $libraryForm['form_title'] !== '' ? $libraryForm['form_title'] : 'Untitled form' }}</span>
                                    <span class="sl-efm-row-meta">{{ $libraryForm['source'] ?? 'Library form #'.$libraryForm['form_id'] }}</span>
                                </div>
                                <div class="sl-efm-row-actions">
                                    <button type="button" class="sl-efm-link" wire:click="previewExistingLibraryForm({{ (int) $libraryForm['form_id'] }})">Preview</button>
                                    <button
                                        type="button"
                                        class="sl-efm-link sl-efm-link--danger"
                                        x-on:click="window.slConfirm('Are you sure you want to remove this form?').then(ok => ok && $wire.deleteExistingLibraryForm({{ (int) $libraryForm['form_id'] }}))"
                                    >Delete</button>
                                    <button
                                        type="button"
                                        class="sl-efm-select"
                                        wire:click="selectExistingFormFromLibrary({{ (int) $libraryForm['form_id'] }})"
                                    >Select</button>
                                </div>
                            </div>
                        @empty
                            <p class="sl-efm-empty">{{ trim($this->existingFormSearch) !== '' ? 'No forms match your search.' : 'No forms in your library.' }}</p>
                        @endforelse
                    @else
                        @if ($this->showOtherAccountLibrary)
                            @forelse ($efm['rows'] as $index => $libraryForm)
                                <div class="sl-efm-row" wire:key="efm-a-{{ $libraryForm['type'] ?? 'library' }}-{{ $libraryForm['id'] ?? $libraryForm['form_id'] }}">
                                    <span class="sl-efm-row-no">{{ $efm['from'] + $index }}</span>
                                    <div class="sl-efm-row-main">
                                        <span class="sl-efm-row-title">{{ $libraryForm['form_title'] !== '' ? $libraryForm['form_title'] : 'Untitled form' }}</span>
                                        <span class="sl-efm-row-meta">{{ $libraryForm['meta'] ?? 'Library form #'.$libraryForm['form_id'] }}</span>
                                    </div>
                                    <div class="sl-efm-row-actions">
                                        <button type="button" class="sl-efm-link" wire:click="previewExistingLibraryForm({{ (int) $libraryForm['form_id'] }})">Preview</button>
                                        <button
                                            type="button"
                                            class="sl-efm-select"
                                            wire:click="selectOtherAccountForm('{{ $libraryForm['type'] ?? 'library' }}', {{ (int) ($libraryForm['id'] ?? $libraryForm['form_id']) }})"
                                        >Select</button>
                                    </div>
                                </div>
                            @empty
                                <p class="sl-efm-empty">{{ trim($this->existingFormSearch) !== '' ? 'No forms match your search.' : 'That account has no forms.' }}</p>
                            @endforelse
                        @else
                            <div class="sl-efm-login">
                                <p class="sl-efm-login-hint">Sign in to another Mavira Health account to browse its saved forms.</p>
                                <label class="sl-efm-field">
                                    <span>Email</span>
                                    <input type="text" maxlength="255" wire:model="otherAccountEmail" autocomplete="off">
                                </label>
                                <label class="sl-efm-field">
                                    <span>Password</span>
                                    <input type="password" maxlength="255" wire:model="otherAccountPassword" autocomplete="off">
                                </label>
                                <button type="button" class="sl-efm-select sl-efm-select--full" wire:click="loginOtherAccountForForms">Log in</button>
                            </div>
                        @endif
                    @endif
                </div>

                @if ($efmShowsList && $efm['pages'] > 1)
                    <div class="sl-efm-pager">
                        <button type="button" class="sl-efm-page-btn" wire:click="goToExistingFormPage(1)" @disabled($efm['page'] <= 1) aria-label="First page">&laquo;</button>
                        <button type="button" class="sl-efm-page-btn" wire:click="goToExistingFormPage({{ $efm['page'] - 1 }})" @disabled($efm['page'] <= 1) aria-label="Previous page">&lsaquo;</button>
                        <span class="sl-efm-page-label">Page {{ $efm['page'] }} of {{ $efm['pages'] }}</span>
                        <button type="button" class="sl-efm-page-btn" wire:click="goToExistingFormPage({{ $efm['page'] + 1 }})" @disabled($efm['page'] >= $efm['pages']) aria-label="Next page">&rsaquo;</button>
                        <button type="button" class="sl-efm-page-btn" wire:click="goToExistingFormPage({{ $efm['pages'] }})" @disabled($efm['page'] >= $efm['pages']) aria-label="Last page">&raquo;</button>
                    </div>
                @endif
            @endif
        </div>
    </div>

    <style>
        .sl-efm-search { display: flex; align-items: center; gap: 12px; padding: 12px 22px 0; }
        .sl-efm-search input {
            flex: 1; min-width: 0; height: 36px; padding: 0 12px; box-sizing: border-box;
            border: 1px solid #d1d5db; border-radius: 8px; font: 13px Arial, Helvetica, sans-serif;
            background: #fff; color: #111827;
        }
        .sl-efm-search input:focus { outline: none; border-color: #0B52CC; box-shadow: 0 0 0 3px rgba(11, 82, 204, .15); }
        .sl-efm-count { flex: none; font: 12px Arial, Helvetica, sans-serif; color: #6b7280; white-space: nowrap; }
        .sl-efm-pager {
            display: flex; align-items: center; justify-content: center; gap: 6px;
            padding: 10px 22px 16px; border-top: 1px solid #e5e7eb;
        }
        .sl-efm-page-btn {
            min-width: 32px; height: 30px; padding: 0 8px; border: 1px solid #d1d5db; border-radius: 6px;
            background: #fff; color: #374151; font: 600 14px Arial, Helvetica, sans-serif; cursor: pointer;
        }
        .sl-efm-page-btn:hover:not(:disabled) { border-color: #0B52CC; color: #0B52CC; }
        .sl-efm-page-btn:disabled { opacity: .4; cursor: default; }
        .sl-efm-page-label { font: 12.5px Arial, Helvetica, sans-serif; color: #374151; padding: 0 6px; }
        html.dark .sl-efm-search input,
        html.dark .sl-efm-page-btn { background: #111827; border-color: #374151; color: #e5e7eb; }
        html.dark .sl-efm-count,
        html.dark .sl-efm-page-label { color: #9ca3af; }
        html.dark .sl-efm-pager { border-top-color: #374151; }
    </style>
@endif
@endisland
