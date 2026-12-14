<?php

namespace App\Services\Medixa;

use App\Models\Medixa\Patient;
use App\Models\Medixa\PatientAccess;
use App\Models\Medixa\PatientSection;
use App\Models\Medixa\TemplateSection;
use App\Models\User;

/**
 * The one place that answers "what may this user do with this patient / section"
 * (docs/owners-patients-spec.md).
 *
 * Access to a patient:
 *   - the patient's owner (patient.owner_user_id) sees and edits everything, hidden sections
 *     included, and manages the patient (details, users, section ticks, devices, orders, reports);
 *   - a user of that owner who is assigned the patient (medixa_patient_user) sees the sections
 *     that are shown and ticked for their role (Family / Carer / Doctor, on the user: the same for
 *     all their patients); with "Edit Profile" they edit those sections and the photo.
 *
 * Each section has five ticks (VISIBILITY): show, public, family, carer, doctor.
 *   patient override (section.visibility, only the ticks that differ)  - set by the owner
 *   > template-wide setting (medixa_template_sections.visibility)       - set in admin
 *   > the section's config 'visibility'.
 * The scan page (no login) shows the sections that are shown and ticked Public.
 * Care notes: every user with access reads and adds; a note is changed / deleted by its author or the owner.
 */
class SectionPermissions
{
    public const SHOW = 'show';

    public const PUBLIC = 'public';

    public const ROLES = ['family', 'carer', 'doctor'];

    /** Tick keys of a section, in display order. */
    public const VISIBILITY = [self::SHOW, self::PUBLIC, 'family', 'carer', 'doctor'];

    /** Ticks that pick an audience (everything but show). */
    public const AUDIENCES = [self::PUBLIC, 'family', 'carer', 'doctor'];

    public const OWNER = 'owner';

    /** @var array<string, PatientAccess|false> */
    private array $assignedCache = [];

    /** Template rows cached per application instance (tests boot a fresh app each time). */
    private static ?int $templateAppId = null;

    /** @var array<string, TemplateSection>|null */
    private static ?array $templateRows = null;

    // ------------------------------------------------------------------ who

    public function isOwner(?User $user, Patient $patient): bool
    {
        return $user !== null
            && $user->care_disabled_at === null
            && (int) $patient->owner_user_id === (int) $user->id;
    }

    /** The user's assignment to the patient (role, can_edit), or null. */
    public function assignment(?User $user, Patient $patient): ?PatientAccess
    {
        if (! $user || ! $user->isCareUser() || (int) $user->owner_id !== (int) $patient->owner_user_id) {
            return null;
        }

        $key = $user->id.':'.$patient->id;

        $this->assignedCache[$key] ??= PatientAccess::query()
            ->where('patient_id', $patient->id)
            ->where('user_id', $user->id)
            ->first() ?? false;

        return $this->assignedCache[$key] ?: null;
    }

    /** A user of the patient's owner, assigned to the patient. */
    public function isAssigned(?User $user, Patient $patient): bool
    {
        return $this->assignment($user, $patient) !== null;
    }

    public function forget(): void
    {
        $this->assignedCache = [];
    }

    public function hasAccess(?User $user, Patient $patient): bool
    {
        return $this->isOwner($user, $patient) || $this->isAssigned($user, $patient);
    }

    /** Owner: details, users, section ticks, devices, orders, reports, archive. */
    public function canManage(?User $user, Patient $patient): bool
    {
        return $this->isOwner($user, $patient);
    }

    /** 'owner', the user's role (family | carer | doctor), or null without access. */
    public function roleFor(?User $user, Patient $patient): ?string
    {
        if ($this->isOwner($user, $patient)) {
            return self::OWNER;
        }

        $assignment = $this->assignment($user, $patient);

        return $assignment ? (string) ($user->care_role ?: 'family') : null;
    }

    public static function roleLabel(?string $role): ?string
    {
        if ($role === null) {
            return null;
        }

        return $role === self::OWNER ? 'Owner' : (string) config('medixa.roles.'.$role, ucfirst($role));
    }

    /** Owner, or an assigned user with "Edit Profile": may change the profile (sections they see, photo). */
    public function canEditProfile(?User $user, Patient $patient): bool
    {
        return $this->isOwner($user, $patient)
            || ($this->isAssigned($user, $patient) && (bool) $user->can_edit);
    }

    // ------------------------------------------------------------------ template

    /** @return array<string, TemplateSection> */
    public static function templateRows(): array
    {
        $appId = spl_object_id(app());

        if (self::$templateRows === null || self::$templateAppId !== $appId) {
            try {
                self::$templateRows = TemplateSection::query()->get()->keyBy('section_key')->all();
            } catch (\Throwable) {
                self::$templateRows = []; // table not migrated yet
            }
            self::$templateAppId = $appId;
        }

        return self::$templateRows;
    }

    public static function flushTemplateCache(): void
    {
        self::$templateRows = null;
    }

    /** Every section defined in config, in template order. @return list<string> */
    public static function sectionKeys(): array
    {
        $keys = array_keys((array) config('medixa.sections', []));
        $rows = self::templateRows();
        $position = array_flip($keys);

        usort($keys, function (string $a, string $b) use ($rows, $position): int {
            $sa = isset($rows[$a]) && $rows[$a]->sort ? $rows[$a]->sort : 1000 + $position[$a];
            $sb = isset($rows[$b]) && $rows[$b]->sort ? $rows[$b]->sort : 1000 + $position[$b];

            return $sa <=> $sb;
        });

        return $keys;
    }

    public static function exists(string $sectionKey): bool
    {
        return is_array(config('medixa.sections.'.$sectionKey));
    }

    /** Section with repeatable rows (config 'items'). */
    public static function isList(string $sectionKey): bool
    {
        return ! empty(config('medixa.sections.'.$sectionKey.'.items.fields'));
    }

    /** @param  mixed  $value  partial or full tick array @return array<string, bool> */
    public static function normalise(mixed $value, ?array $base = null): array
    {
        $base ??= array_fill_keys(self::VISIBILITY, false);
        $out = [];
        foreach (self::VISIBILITY as $tick) {
            $out[$tick] = is_array($value) && array_key_exists($tick, $value)
                ? filter_var($value[$tick], FILTER_VALIDATE_BOOLEAN)
                : (bool) ($base[$tick] ?? false);
        }

        return $out;
    }

    /** Ticks from config only. @return array<string, bool> */
    public static function configDefaults(string $sectionKey): array
    {
        return self::normalise(
            (array) config('medixa.sections.'.$sectionKey.'.visibility', []),
            [self::SHOW => true, self::PUBLIC => false] + array_fill_keys(self::ROLES, true),
        );
    }

    /** Template-wide ticks for a section (admin template, else config). @return array<string, bool> */
    public static function defaultsFor(string $sectionKey): array
    {
        return self::normalise(self::templateRows()[$sectionKey]->visibility ?? null, self::configDefaults($sectionKey));
    }

    /**
     * Only the ticks of $ticks that differ from $defaults (what is stored as an override), or null.
     *
     * @return array<string, bool>|null
     */
    public static function overrides(array $ticks, array $defaults): ?array
    {
        $out = [];
        foreach (self::VISIBILITY as $tick) {
            if ((bool) ($ticks[$tick] ?? false) !== (bool) ($defaults[$tick] ?? false)) {
                $out[$tick] = (bool) ($ticks[$tick] ?? false);
            }
        }

        return $out === [] ? null : $out;
    }

    // ------------------------------------------------------------------ patient sections

    private function sectionRow(Patient $patient, string $sectionKey): ?PatientSection
    {
        return $patient->relationLoaded('sections')
            ? $patient->sections->firstWhere('section_key', $sectionKey)
            : $patient->sections()->where('section_key', $sectionKey)->first();
    }

    /** Effective ticks of one section of one patient. @return array<string, bool> */
    public function visibilityFor(Patient $patient, string $sectionKey, ?PatientSection $section = null): array
    {
        $section ??= $this->sectionRow($patient, $sectionKey);

        return self::normalise($section?->visibility, self::defaultsFor($sectionKey));
    }

    /** Has this patient's section its own ticks (differing from the template)? */
    public function isCustomised(Patient $patient, string $sectionKey, ?PatientSection $section = null): bool
    {
        $section ??= $this->sectionRow($patient, $sectionKey);

        return self::overrides($this->visibilityFor($patient, $sectionKey, $section), self::defaultsFor($sectionKey)) !== null;
    }

    /** Show toggle on. */
    public function isShown(Patient $patient, string $sectionKey): bool
    {
        return self::exists($sectionKey) && $this->visibilityFor($patient, $sectionKey)[self::SHOW];
    }

    public function canView(?User $user, Patient $patient, string $sectionKey): bool
    {
        if (! self::exists($sectionKey)) {
            return false;
        }

        if ($this->isOwner($user, $patient)) {
            return true;
        }

        $role = $this->roleFor($user, $patient);
        if ($role === null) {
            return false;
        }

        $ticks = $this->visibilityFor($patient, $sectionKey);

        return $ticks[self::SHOW] && ($ticks[$role] ?? false);
    }

    /** Add, change and remove information in the section. */
    public function canEdit(?User $user, Patient $patient, string $sectionKey): bool
    {
        return $this->canEditProfile($user, $patient) && $this->canView($user, $patient, $sectionKey);
    }

    /** Section keys the user can view, in template order. @return list<string> */
    public function viewableSections(?User $user, Patient $patient): array
    {
        if (! $this->hasAccess($user, $patient)) {
            return [];
        }

        return array_values(array_filter(
            self::sectionKeys(),
            fn (string $key): bool => $this->canView($user, $patient, $key),
        ));
    }

    /** Sections on the public scan page: shown and ticked Public. @return list<string> */
    public function publicSections(Patient $patient): array
    {
        if (! config('medixa.public_emergency_view', true)) {
            return [];
        }

        return array_values(array_filter(
            self::sectionKeys(),
            function (string $key) use ($patient): bool {
                $ticks = $this->visibilityFor($patient, $key);

                return $ticks[self::SHOW] && $ticks[self::PUBLIC];
            },
        ));
    }

    // ------------------------------------------------------------------ care notes

    /** Every user with access reads care notes. */
    public function canReadNotes(?User $user, Patient $patient): bool
    {
        return $this->hasAccess($user, $patient);
    }

    /** Every user with access adds care notes. */
    public function canAddNotes(?User $user, Patient $patient): bool
    {
        return $this->hasAccess($user, $patient);
    }

    /** A note is changed / deleted by its author or the owner. */
    public function canModifyNote(?User $user, Patient $patient, ?int $authorId): bool
    {
        if (! $user || ! $this->hasAccess($user, $patient)) {
            return false;
        }

        return $this->isOwner($user, $patient) || ($authorId !== null && (int) $authorId === (int) $user->id);
    }
}
