<?php

namespace App\Http\Controllers\Medixa;

use App\Http\Controllers\Controller;
use App\Models\Medixa\Participant;
use App\Services\Medixa\AccessLogger;
use App\Services\Medixa\Roles;
use App\Services\Medixa\SectionPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Per participant: Show toggle and the Public / Family / Carer / Doctor ticks of every section (managers only). */
class SectionSettingsController extends Controller
{
    public function edit(Request $request, Participant $participant): View
    {
        $perms = $this->authorizeManage($request, $participant);
        $participant->load('sections');

        $rows = [];
        foreach (SectionPermissions::tickableKeys() as $key) {
            $section = $participant->sections->firstWhere('section_key', $key);
            $rows[$key] = [
                'label' => config('medixa.sections.'.$key.'.label', $key),
                'ticks' => $perms->visibilityFor($participant, $key, $section),
                'defaults' => SectionPermissions::defaultsFor($key),
                'customised' => $perms->isCustomised($participant, $key, $section),
            ];
        }

        return view('medixa.participants.settings', [
            'participant' => $participant,
            'rows' => $rows,
            'audiences' => self::audienceLabels(),
        ]);
    }

    /**
     * Payload: rows[section]=1 (the row was on the form, so unticked boxes mean "off"),
     * ticks[section][show|public|family|carer|doctor]=1, reset[section]=1 (back to the template).
     */
    public function update(Request $request, Participant $participant, AccessLogger $logger): RedirectResponse
    {
        $perms = $this->authorizeManage($request, $participant);

        $request->validate([
            'rows' => ['nullable', 'array'],
            'reset' => ['nullable', 'array'],
            'ticks' => ['nullable', 'array'],
            'ticks.*' => ['array'],
            'ticks.*.*' => ['nullable', 'boolean'],
        ]);

        $rowsInput = (array) $request->input('rows', []);
        $resetInput = (array) $request->input('reset', []);
        $ticksInput = (array) $request->input('ticks', []);

        foreach (SectionPermissions::tickableKeys() as $key) {
            if (empty($rowsInput[$key]) && ! array_key_exists($key, $ticksInput) && empty($resetInput[$key])) {
                continue; // not on the form
            }

            $section = $participant->section($key);
            $defaults = SectionPermissions::defaultsFor($key);
            $before = $perms->visibilityFor($participant, $key, $section);

            $after = ! empty($resetInput[$key])
                ? $defaults
                : SectionPermissions::normalise(array_map(fn ($v) => (bool) $v, (array) ($ticksInput[$key] ?? [])) + array_fill_keys(SectionPermissions::VISIBILITY, false));

            if ($after[SectionPermissions::SHOW] !== $before[SectionPermissions::SHOW]) {
                $logger->log($participant, 'toggle_section', $key, 'portal', $after[SectionPermissions::SHOW] ? 'Shown' : 'Hidden');
            }
            if (array_diff_key($after, [SectionPermissions::SHOW => 1]) != array_diff_key($before, [SectionPermissions::SHOW => 1])) {
                $logger->log($participant, 'visibility_changed', $key, 'portal', self::describe($after));
            }

            // Only the ticks that differ from the template are stored, so template changes still apply.
            $section->update(['visibility' => SectionPermissions::overrides($after, $defaults)]);
        }

        return redirect()->route('medixa.participants.settings', $participant)->with('status', 'Section settings saved.');
    }

    /** Quick Show / Hide button on the profile. */
    public function toggle(Request $request, Participant $participant, string $section, AccessLogger $logger): RedirectResponse
    {
        $perms = $this->authorizeManage($request, $participant);
        abort_unless(in_array($section, SectionPermissions::tickableKeys(), true), 404);

        $row = $participant->section($section);
        $ticks = $perms->visibilityFor($participant, $section, $row);
        $ticks[SectionPermissions::SHOW] = ! $ticks[SectionPermissions::SHOW];
        $row->update(['visibility' => SectionPermissions::overrides($ticks, SectionPermissions::defaultsFor($section))]);

        $visible = $ticks[SectionPermissions::SHOW];
        $logger->log($participant, 'toggle_section', $section, 'portal', $visible ? 'Shown' : 'Hidden');

        $label = config('medixa.sections.'.$section.'.label', $section);

        return back(fallback: route('medixa.participants.show', $participant))
            ->with('status', $label.($visible ? ' is now shown.' : ' is now hidden (only managers see it).'));
    }

    /** @return array<string, string> public|family|carer|doctor => label */
    public static function audienceLabels(): array
    {
        $roles = Roles::options();

        return [
            SectionPermissions::PUBLIC => 'Public',
            Roles::FAMILY => $roles[Roles::FAMILY],
            Roles::CARER => $roles[Roles::CARER],
            Roles::DOCTOR => $roles[Roles::DOCTOR],
        ];
    }

    /** "Public, Family, Carer" or "Managers only". */
    public static function describe(array $ticks): string
    {
        $on = [];
        foreach (self::audienceLabels() as $tick => $label) {
            if (! empty($ticks[$tick])) {
                $on[] = $label;
            }
        }

        return ($on === [] ? 'Managers only' : implode(', ', $on)).(empty($ticks[SectionPermissions::SHOW]) ? ' (hidden)' : '');
    }

    private function authorizeManage(Request $request, Participant $participant): SectionPermissions
    {
        $perms = app(SectionPermissions::class);
        abort_unless($perms->canManage($request->user(), $participant), 403);

        return $perms;
    }
}
