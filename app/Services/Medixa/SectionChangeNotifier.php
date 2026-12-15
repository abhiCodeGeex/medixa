<?php

namespace App\Services\Medixa;

use App\Models\Medixa\Patient;
use App\Models\User;
use App\Notifications\Medixa\SectionAlertUpdated;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

/**
 * When the Red Alerts or High Risk Health Conditions section of a patient is added, changed or
 * cleared, tell everyone related to the patient (email + bell): the owner and every assigned user
 * who can see that section (SectionPermissions::canView), except the person who made the change.
 * Nothing is sent when the saved data is the same as before.
 */
class SectionChangeNotifier
{
    /** Sections whose changes are sent out. */
    public const SECTIONS = ['red_alerts', 'high_risk'];

    public function __construct(private readonly SectionPermissions $perms) {}

    public static function watches(string $sectionKey): bool
    {
        return in_array($sectionKey, self::SECTIONS, true);
    }

    /** True when the section's content differs (empty before and after counts as unchanged). */
    public static function changed(?array $old, ?array $new): bool
    {
        $old = self::normalise((array) $old);
        $new = self::normalise((array) $new);

        return $old != $new;
    }

    /**
     * Send the alert if the section is watched and its data changed. Returns the users notified.
     *
     * @return Collection<int, User>
     */
    public function sectionSaved(Patient $patient, string $sectionKey, User $editor, ?array $old, ?array $new): Collection
    {
        if (! self::watches($sectionKey) || ! self::changed($old, $new)) {
            return collect();
        }

        $recipients = $this->recipients($patient, $sectionKey, $editor);
        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, SectionAlertUpdated::make($patient, $sectionKey, $editor, self::lines($sectionKey, (array) $new)));
        }

        return $recipients;
    }

    /** Owner + assigned users who can view the section, minus the editor. @return Collection<int, User> */
    public function recipients(Patient $patient, string $sectionKey, User $editor): Collection
    {
        $patient->loadMissing('owner');

        return collect([$patient->owner])
            ->merge($patient->users()->get())
            ->filter()
            ->unique('id')
            ->reject(fn (User $user): bool => (int) $user->id === (int) $editor->id || $user->care_disabled_at !== null)
            ->filter(fn (User $user): bool => $this->perms->canView($user, $patient, $sectionKey))
            ->values();
    }

    /**
     * The section's current content as readable lines: one per list item ("Alert – what to do"),
     * then the plain fields that hold a value ("Blood type: O+").
     *
     * @return list<string>
     */
    public static function lines(string $sectionKey, array $data): array
    {
        $def = (array) config('medixa.sections.'.$sectionKey, []);
        $lines = [];

        foreach ((array) ($data['items'] ?? []) as $item) {
            $parts = [];
            foreach ((array) ($def['items']['fields'] ?? []) as $field) {
                $value = self::display($field, $item[$field['name']] ?? null);
                if ($value !== null) {
                    $parts[] = $value;
                }
            }
            if ($parts !== []) {
                $lines[] = implode(' – ', $parts);
            }
        }

        foreach ((array) ($def['fields'] ?? []) as $field) {
            if (($field['type'] ?? 'text') === 'files') {
                continue;
            }
            $value = self::display($field, $data[$field['name']] ?? null);
            if ($value !== null) {
                $lines[] = $field['label'].': '.$value;
            }
        }

        return $lines;
    }

    private static function display(array $field, mixed $value): ?string
    {
        if (($field['type'] ?? 'text') === 'boolean') {
            return $value ? 'Yes' : null;
        }
        if (is_array($value) || ! filled(is_string($value) ? trim($value) : $value)) {
            return null;
        }

        return trim((string) $value);
    }

    /** Blanks, false and empty lists are "nothing"; strings are trimmed. */
    private static function normalise(mixed $value): mixed
    {
        if (is_array($value)) {
            $out = [];
            foreach ($value as $key => $item) {
                // Entry ids / added and edited times / author are bookkeeping, not content.
                if (in_array($key, SectionEntries::META, true)) {
                    continue;
                }
                $item = self::normalise($item);
                if ($item !== null) {
                    $out[$key] = $item;
                }
            }
            if (array_is_list($value)) {
                $out = array_values($out);
            }

            return $out === [] ? null : $out;
        }
        if (is_string($value)) {
            $value = trim($value);

            return $value === '' ? null : $value;
        }

        return $value === false ? null : $value;
    }
}
