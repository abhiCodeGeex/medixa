<?php

namespace App\Http\Controllers\Medixa;

use App\Http\Controllers\Controller;
use App\Models\Medixa\Patient;
use App\Services\Medixa\AccessLogger;
use App\Services\Medixa\SectionPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Per patient: Show toggle and the Public / Family / Carer / Doctor ticks of every section (owner only). */
class SectionSettingsController extends Controller
{
    public function edit(Request $request, Patient $patient): View
    {
        $perms = $this->authorizeManage($request, $patient);
        $patient->load('sections');

        $rows = [];
        foreach (SectionPermissions::sectionKeys() as $key) {
            $section = $patient->sections->firstWhere('section_key', $key);
            $rows[$key] = [
                'label' => config('medixa.sections.'.$key.'.label', $key),
                'description' => config('medixa.sections.'.$key.'.description'),
                'ticks' => $perms->visibilityFor($patient, $key, $section),
                'defaults' => SectionPermissions::defaultsFor($key),
                'customised' => $perms->isCustomised($patient, $key, $section),
            ];
        }

        return view('medixa.patients.settings', [
            'patient' => $patient,
            'rows' => $rows,
            'audiences' => self::audienceLabels(),
        ]);
    }

    /**
     * Payload: rows[section]=1 (the row was on the form, so unticked boxes mean "off"),
     * ticks[section][show|public|family|carer|doctor]=1, reset[section]=1 (back to the template).
     */
    public function update(Request $request, Patient $patient, AccessLogger $logger): RedirectResponse
    {
        $perms = $this->authorizeManage($request, $patient);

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

        foreach (SectionPermissions::sectionKeys() as $key) {
            if (empty($rowsInput[$key]) && ! array_key_exists($key, $ticksInput) && empty($resetInput[$key])) {
                continue; // not on the form
            }

            $section = $patient->section($key);
            $defaults = SectionPermissions::defaultsFor($key);
            $before = $perms->visibilityFor($patient, $key, $section);

            $after = ! empty($resetInput[$key])
                ? $defaults
                : SectionPermissions::normalise(array_map(fn ($v) => (bool) $v, (array) ($ticksInput[$key] ?? [])) + array_fill_keys(SectionPermissions::VISIBILITY, false));

            if ($after[SectionPermissions::SHOW] !== $before[SectionPermissions::SHOW]) {
                $logger->log($patient, 'toggle_section', $key, 'portal', $after[SectionPermissions::SHOW] ? 'Shown' : 'Hidden');
            }
            if (array_diff_key($after, [SectionPermissions::SHOW => 1]) != array_diff_key($before, [SectionPermissions::SHOW => 1])) {
                $logger->log($patient, 'visibility_changed', $key, 'portal', self::describe($after));
            }

            // Only the ticks that differ from the template are stored, so template changes still apply.
            $section->update(['visibility' => SectionPermissions::overrides($after, $defaults)]);
        }

        return redirect()->route('medixa.patients.settings', $patient)->with('status', 'Section settings saved.');
    }

    /** Quick Show / Hide button on the profile. */
    public function toggle(Request $request, Patient $patient, string $section, AccessLogger $logger): RedirectResponse
    {
        $perms = $this->authorizeManage($request, $patient);
        abort_unless(in_array($section, SectionPermissions::sectionKeys(), true), 404);

        $row = $patient->section($section);
        $ticks = $perms->visibilityFor($patient, $section, $row);
        $ticks[SectionPermissions::SHOW] = ! $ticks[SectionPermissions::SHOW];
        $row->update(['visibility' => SectionPermissions::overrides($ticks, SectionPermissions::defaultsFor($section))]);

        $visible = $ticks[SectionPermissions::SHOW];
        $logger->log($patient, 'toggle_section', $section, 'portal', $visible ? 'Shown' : 'Hidden');

        $label = config('medixa.sections.'.$section.'.label', $section);

        return back(fallback: route('medixa.patients.show', $patient))
            ->with('status', $label.($visible ? ' is now shown.' : ' is now hidden from all users.'));
    }

    /** @return array<string, string> public|family|carer|doctor => label */
    public static function audienceLabels(): array
    {
        return [SectionPermissions::PUBLIC => 'Public'] + (array) config('medixa.roles', []);
    }

    /** "Public, Family, Carer" or "Owner only". */
    public static function describe(array $ticks): string
    {
        $on = [];
        foreach (self::audienceLabels() as $tick => $label) {
            if (! empty($ticks[$tick])) {
                $on[] = $label;
            }
        }

        return ($on === [] ? 'Owner only' : implode(', ', $on)).(empty($ticks[SectionPermissions::SHOW]) ? ' (hidden)' : '');
    }

    private function authorizeManage(Request $request, Patient $patient): SectionPermissions
    {
        $perms = app(SectionPermissions::class);
        abort_unless($perms->canManage($request->user(), $patient), 403);

        return $perms;
    }
}
