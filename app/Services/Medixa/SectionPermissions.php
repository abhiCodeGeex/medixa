<?php

namespace App\Services\Medixa;

use App\Models\Medixa\OrganisationMember;
use App\Models\Medixa\Participant;
use App\Models\Medixa\ParticipantAccess;
use App\Models\Medixa\ParticipantSection;
use App\Models\Medixa\TemplateSection;
use App\Models\User;

/**
 * The one place that answers "what may this user do with this participant / section".
 *
 * Role of a user on a participant (Roles) = the stronger of
 *   - a direct grant on the participant (medixa_participant_user), and
 *   - their role in the participant's organisation (medixa_organisation_members);
 * Edit Profile (can_edit) if either has it. Managers always edit.
 *
 * Each section has five ticks (VISIBILITY): show, public, family, carer, doctor.
 *   participant override (section.visibility, only the ticks that differ)  - set by managers
 *   > template-wide setting (medixa_template_sections.visibility)          - set in admin
 *   > the section's config 'visibility'.
 * Managers see every section, hidden ones included. Everyone else sees a section only when it
 * is shown and ticked for their role. Editing = manager, or Edit Profile + can see the section.
 * The scan page (no login) shows the sections that are shown and ticked Public.
 * Record sections (care notes) have no ticks: every authorised user reads and adds to them.
 */
class SectionPermissions
{
    public const SHOW = 'show';

    public const PUBLIC = 'public';

    /** Tick keys of a section, in display order. */
    public const VISIBILITY = [self::SHOW, self::PUBLIC, Roles::FAMILY, Roles::CARER, Roles::DOCTOR];

    /** Ticks that pick an audience (everything but show). */
    public const AUDIENCES = [self::PUBLIC, Roles::FAMILY, Roles::CARER, Roles::DOCTOR];

    /** @var array<string, array{role: string, can_edit: bool}|null> */
    private array $accessCache = [];

    /** Template rows cached per application instance (tests boot a fresh app each time). */
    private static ?int $templateAppId = null;

    /** @var array<string, TemplateSection>|null */
    private static ?array $templateRows = null;

    // ------------------------------------------------------------------ roles

    /**
     * Effective access of a user on a participant, or null without access.
     *
     * @return array{role: string, can_edit: bool}|null
     */
    public function accessFor(?User $user, Participant $participant): ?array
    {
        if (! $user) {
            return null;
        }

        $key = $user->id.':'.$participant->id;

        if (! array_key_exists($key, $this->accessCache)) {
            $direct = ParticipantAccess::query()
                ->where('participant_id', $participant->id)
                ->where('user_id', $user->id)
                ->first(['role', 'can_edit']);

            $viaOrganisation = $participant->organisation_id
                ? OrganisationMember::query()
                    ->where('organisation_id', $participant->organisation_id)
                    ->where('user_id', $user->id)
                    ->first(['role', 'can_edit'])
                : null;

            $role = Roles::stronger($direct?->role, $viaOrganisation?->role);

            $this->accessCache[$key] = $role === null ? null : [
                'role' => $role,
                'can_edit' => $role === Roles::MANAGER || (bool) $direct?->can_edit || (bool) $viaOrganisation?->can_edit,
            ];
        }

        return $this->accessCache[$key];
    }

    public function roleFor(?User $user, Participant $participant): ?string
    {
        return $this->accessFor($user, $participant)['role'] ?? null;
    }

    public function forget(): void
    {
        $this->accessCache = [];
    }

    public function hasAccess(?User $user, Participant $participant): bool
    {
        return $this->accessFor($user, $participant) !== null;
    }

    public function canManage(?User $user, Participant $participant): bool
    {
        return $this->roleFor($user, $participant) === Roles::MANAGER;
    }

    /** Manager, or "Edit Profile" ticked (directly or in the team): may change the profile. */
    public function canEditProfile(?User $user, Participant $participant): bool
    {
        return (bool) ($this->accessFor($user, $participant)['can_edit'] ?? false);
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

    /** @deprecated same as sectionKeys() (sections can no longer be switched off template-wide). */
    public static function allSectionKeys(): array
    {
        return self::sectionKeys();
    }

    public static function exists(string $sectionKey): bool
    {
        return is_array(config('medixa.sections.'.$sectionKey));
    }

    /** Record section (care notes): no ticks, open to every authorised user. */
    public static function isRecords(string $sectionKey): bool
    {
        return ! empty(config('medixa.sections.'.$sectionKey.'.records'));
    }

    /** Sections with ticks (everything but record sections), in template order. @return list<string> */
    public static function tickableKeys(): array
    {
        return array_values(array_filter(self::sectionKeys(), fn (string $k): bool => ! self::isRecords($k)));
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
            [self::SHOW => true] + array_fill_keys(self::AUDIENCES, false),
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

    // ------------------------------------------------------------------ participant sections

    private function sectionRow(Participant $participant, string $sectionKey): ?ParticipantSection
    {
        return $participant->relationLoaded('sections')
            ? $participant->sections->firstWhere('section_key', $sectionKey)
            : $participant->sections()->where('section_key', $sectionKey)->first();
    }

    /** Effective ticks of one section of one participant. @return array<string, bool> */
    public function visibilityFor(Participant $participant, string $sectionKey, ?ParticipantSection $section = null): array
    {
        $section ??= $this->sectionRow($participant, $sectionKey);

        return self::normalise($section?->visibility, self::defaultsFor($sectionKey));
    }

    /** Has this participant's section its own ticks (differing from the template)? */
    public function isCustomised(Participant $participant, string $sectionKey, ?ParticipantSection $section = null): bool
    {
        $section ??= $this->sectionRow($participant, $sectionKey);

        return self::overrides($this->visibilityFor($participant, $sectionKey, $section), self::defaultsFor($sectionKey)) !== null;
    }

    /** Show toggle on (record sections are always shown). */
    public function isShown(Participant $participant, string $sectionKey): bool
    {
        return self::exists($sectionKey)
            && (self::isRecords($sectionKey) || $this->visibilityFor($participant, $sectionKey)[self::SHOW]);
    }

    public function canView(?User $user, Participant $participant, string $sectionKey): bool
    {
        if (! self::exists($sectionKey)) {
            return false;
        }

        $role = $this->roleFor($user, $participant);
        if ($role === null) {
            return false;
        }
        if ($role === Roles::MANAGER || self::isRecords($sectionKey)) {
            return true;
        }

        $ticks = $this->visibilityFor($participant, $sectionKey);

        return $ticks[self::SHOW] && ($ticks[$role] ?? false);
    }

    /** Add, change and remove information in the section (record sections: see the care-note rules). */
    public function canEdit(?User $user, Participant $participant, string $sectionKey): bool
    {
        return ! self::isRecords($sectionKey)
            && $this->canEditProfile($user, $participant)
            && $this->canView($user, $participant, $sectionKey);
    }

    /** Section keys the user can view, in template order. @return list<string> */
    public function viewableSections(?User $user, Participant $participant): array
    {
        if (! $this->hasAccess($user, $participant)) {
            return [];
        }

        return array_values(array_filter(
            self::sectionKeys(),
            fn (string $key): bool => $this->canView($user, $participant, $key),
        ));
    }

    /** Sections on the public scan page: shown and ticked Public. @return list<string> */
    public function publicSections(Participant $participant): array
    {
        return array_values(array_filter(
            self::tickableKeys(),
            function (string $key) use ($participant): bool {
                $ticks = $this->visibilityFor($participant, $key);

                return $ticks[self::SHOW] && $ticks[self::PUBLIC];
            },
        ));
    }

    // ------------------------------------------------------------------ records (care notes)

    /** Every authorised user reads and adds care notes. */
    public function canAddRecords(?User $user, Participant $participant): bool
    {
        return $this->hasAccess($user, $participant);
    }

    /** A note is changed / deleted by its author or a manager. */
    public function canModifyRecord(?User $user, Participant $participant, ?int $authorId): bool
    {
        if (! $user || ! $this->hasAccess($user, $participant)) {
            return false;
        }

        return $this->canManage($user, $participant) || ($authorId !== null && (int) $authorId === (int) $user->id);
    }
}
