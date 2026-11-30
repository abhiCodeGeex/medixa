<?php

namespace App\Http\Controllers\Medixa;

use App\Http\Controllers\Controller;
use App\Models\Medixa\Participant;
use App\Services\Medixa\AccessLogger;
use App\Services\Medixa\SectionPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Show/hide toggles and the per-level permission matrix (managers only). */
class SectionSettingsController extends Controller
{
    public function edit(Request $request, Participant $participant): View
    {
        $perms = $this->authorizeManage($request, $participant);
        $participant->load('sections');

        $rows = [];
        foreach (SectionPermissions::sectionKeys() as $key) {
            $section = $participant->sections->firstWhere('section_key', $key);
            $rows[$key] = [
                'label' => config('medixa.sections.'.$key.'.label', $key),
                'visible' => $section?->is_visible ?? true,
                'matrix' => $perms->matrixFor($participant, $key, $section),
                'defaults' => SectionPermissions::defaultsFor($key),
                'customised' => ! empty($section?->permissions),
            ];
        }

        return view('medixa.participants.settings', [
            'participant' => $participant,
            'rows' => $rows,
            'levels' => (array) config('medixa.levels'),
            'actions' => SectionPermissions::ACTIONS,
        ]);
    }

    /**
     * Payload: visible[section]=1, rows[section]=1 (row was on the form, so unticked levels mean
     * "no actions"), permissions[section][level][]=action, reset[section]=1 (back to template defaults).
     * A level sent as a single legacy string ('none'|'view'|'edit') is still understood.
     */
    public function update(Request $request, Participant $participant, AccessLogger $logger): RedirectResponse
    {
        $perms = $this->authorizeManage($request, $participant);
        $keys = SectionPermissions::sectionKeys();
        $levels = array_keys((array) config('medixa.levels'));

        $request->validate([
            'visible' => ['nullable', 'array'],
            'rows' => ['nullable', 'array'],
            'reset' => ['nullable', 'array'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['array'],
            'permissions.*.*' => ['nullable'],
            'permissions.*.*.*' => ['nullable', Rule::in(SectionPermissions::ACTIONS)],
        ]);

        $visibleInput = (array) $request->input('visible', []);
        $rowsInput = (array) $request->input('rows', []);
        $resetInput = (array) $request->input('reset', []);
        $permInput = (array) $request->input('permissions', []);

        foreach ($keys as $key) {
            $section = $participant->section($key);
            $defaults = SectionPermissions::defaultsFor($key);
            $before = $perms->matrixFor($participant, $key, $section);
            $onForm = ! empty($rowsInput[$key]) || array_key_exists($key, $permInput);

            // Only store levels that differ from the defaults, so template changes still apply.
            $overrides = [];
            if (empty($resetInput[$key])) {
                foreach ($levels as $level) {
                    $raw = $permInput[$key][$level] ?? $permInput[$key][(string) $level] ?? null;
                    $value = $onForm ? SectionPermissions::normalise($raw ?? []) : $before[$level];
                    if ($value !== $defaults[$level]) {
                        $overrides[$level] = $value;
                    }
                }
            }
            $after = array_replace($defaults, $overrides);
            $visible = ! empty($visibleInput[$key]);

            if ($visible !== (bool) ($section->is_visible ?? true)) {
                $logger->log($participant, 'toggle_section', $key, 'portal', $visible ? 'Shown' : 'Hidden');
            }
            if ($after != $before) {
                $logger->log($participant, 'permissions_changed', $key, 'portal', $this->describe($after));
            }

            $section->update([
                'is_visible' => $visible,
                'permissions' => $overrides ?: null,
            ]);
        }

        return redirect()->route('medixa.participants.settings', $participant)->with('status', 'Section settings saved.');
    }

    public function toggle(Request $request, Participant $participant, string $section, AccessLogger $logger): RedirectResponse
    {
        $this->authorizeManage($request, $participant);
        abort_unless(in_array($section, SectionPermissions::sectionKeys(), true), 404);

        $row = $participant->section($section);
        $visible = ! ($row->is_visible ?? true);
        $row->update(['is_visible' => $visible]);
        $logger->log($participant, 'toggle_section', $section, 'portal', $visible ? 'Shown' : 'Hidden');

        $label = config('medixa.sections.'.$section.'.label', $section);

        return back(fallback: route('medixa.participants.show', $participant))
            ->with('status', $label.($visible ? ' is now shown.' : ' is now hidden.'));
    }

    private function authorizeManage(Request $request, Participant $participant): SectionPermissions
    {
        $perms = app(SectionPermissions::class);
        abort_unless($perms->canManage($request->user(), $participant), 403);

        return $perms;
    }

    private function describe(array $matrix): string
    {
        return collect($matrix)->map(fn ($p, $l) => 'L'.$l.': '.($p === [] ? 'none' : implode('+', $p)))->implode(', ');
    }
}
