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
 * Level (1-4) of a user on a participant = the higher of
 *   - a direct grant on the participant (medixa_participant_user), and
 *   - their membership level in the participant's organisation (medixa_organisation_members).
 *
 * Each section grants each level any of the actions view / create / edit / delete:
 *   participant override (section.permissions)          - set by the participant's managers
 *   > template-wide setting (medixa_template_sections)   - set in admin
 *   > the section's config 'default_permissions'
 *   > config('medixa.default_permissions').
 * A section switched off in the template does not exist for anyone. A section hidden on a
 * participant (show/hide toggle) is seen only by managers (level >= manage_level).
 */
class SectionPermissions
{
    public const VIEW = 'view';

    public const CREATE = 'create';

    public const EDIT = 'edit';

    public const DELETE = 'delete';

    public const ACTIONS = [self::VIEW, self::CREATE, self::EDIT, self::DELETE];

    /** @deprecated legacy summary value of permissionFor() */
    public const NONE = 'none';

    /** @var array<string, int|null> */
    private array $levelCache = [];

    /** Template rows cached per application instance (tests boot a fresh app each time). */
    private static ?int $templateAppId = null;

    /** @var array<string, TemplateSection>|null */
    private static ?array $templateRows = null;

    // ------------------------------------------------------------------ levels

    public function levelFor(?User $user, Participant $participant): ?int
    {
        if (! $user) {
            return null;
        }

        $key = $user->id.':'.$participant->id;

        if (! array_key_exists($key, $this->levelCache)) {
            $direct = ParticipantAccess::query()
                ->where('participant_id', $participant->id)
                ->where('user_id', $user->id)
                ->value('level');

            $viaOrganisation = $participant->organisation_id
                ? OrganisationMember::query()
                    ->where('organisation_id', $participant->organisation_id)
                    ->where('user_id', $user->id)
                    ->value('level')
                : null;

            $levels = array_filter([$direct, $viaOrganisation], fn ($l) => $l !== null);
            $this->levelCache[$key] = $levels === [] ? null : (int) max($levels);
        }

        return $this->levelCache[$key];
    }

    public function forget(): void
    {
        $this->levelCache = [];
    }

    public function hasAccess(?User $user, Participant $participant): bool
    {
        return $this->levelFor($user, $participant) !== null;
    }

    public function canManage(?User $user, Participant $participant): bool
    {
        $level = $this->levelFor($user, $participant);

        return $level !== null && $level >= (int) config('medixa.manage_level', 4);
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

    /** Every section defined in config, in template order (enabled or not). @return list<string> */
    public static function allSectionKeys(): array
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

    public static function isEnabledInTemplate(string $sectionKey): bool
    {
        if (! array_key_exists($sectionKey, (array) config('medixa.sections', []))) {
            return false;
        }

        return self::templateRows()[$sectionKey]->is_enabled ?? true;
    }

    /** Sections that are part of the template (enabled in admin). @return list<string> */
    public static function sectionKeys(): array
    {
        return array_values(array_filter(self::allSectionKeys(), fn (string $k): bool => self::isEnabledInTemplate($k)));
    }

    /** Template-level matrix for a section. @return array<int, list<string>> level => actions */
    public static function defaultsFor(string $sectionKey): array
    {
        $defaults = self::templateRows()[$sectionKey]->permissions ?? null;
        $defaults ??= config('medixa.sections.'.$sectionKey.'.default_permissions')
            ?? config('medixa.default_permissions', []);

        $out = [];
        foreach (array_keys((array) config('medixa.levels', [])) as $level) {
            $out[(int) $level] = self::normalise($defaults[$level] ?? $defaults[(string) $level] ?? []);
        }

        return $out;
    }

    /**
     * Normalises a stored value to a list of actions. Accepts the current format (list of
     * actions) and the earlier single value ('none' | 'view' | 'edit').
     *
     * @return list<string>
     */
    public static function normalise(mixed $value): array
    {
        if (is_string($value)) {
            return match ($value) {
                'view' => [self::VIEW],
                'edit' => [self::VIEW, self::CREATE, self::EDIT],
                'create' => [self::VIEW, self::CREATE],
                'delete' => [self::VIEW, self::DELETE],
                default => [],
            };
        }

        $actions = array_values(array_intersect(self::ACTIONS, (array) $value));

        // Any write action implies being able to see the section.
        if ($actions !== [] && ! in_array(self::VIEW, $actions, true)) {
            array_unshift($actions, self::VIEW);
        }

        return $actions;
    }

    // ------------------------------------------------------------------ participant sections

    private function sectionRow(Participant $participant, string $sectionKey): ?ParticipantSection
    {
        return $participant->relationLoaded('sections')
            ? $participant->sections->firstWhere('section_key', $sectionKey)
            : $participant->sections()->where('section_key', $sectionKey)->first();
    }

    /** Effective matrix for one section of one participant. @return array<int, list<string>> */
    public function matrixFor(Participant $participant, string $sectionKey, ?ParticipantSection $section = null): array
    {
        $section ??= $this->sectionRow($participant, $sectionKey);
        $matrix = self::defaultsFor($sectionKey);

        foreach ((array) ($section?->permissions ?? []) as $level => $value) {
            if (array_key_exists((int) $level, $matrix)) {
                $matrix[(int) $level] = self::normalise($value);
            }
        }

        return $matrix;
    }

    public function isVisible(Participant $participant, string $sectionKey): bool
    {
        return self::isEnabledInTemplate($sectionKey)
            && ($this->sectionRow($participant, $sectionKey)?->is_visible ?? true);
    }

    /** Actions this user has on this section. @return list<string> */
    public function actionsFor(?User $user, Participant $participant, string $sectionKey): array
    {
        if (! self::isEnabledInTemplate($sectionKey)) {
            return [];
        }

        $level = $this->levelFor($user, $participant);
        if ($level === null) {
            return [];
        }

        $section = $this->sectionRow($participant, $sectionKey);
        if (! ($section?->is_visible ?? true) && ! $this->canManage($user, $participant)) {
            return [];
        }

        return $this->matrixFor($participant, $sectionKey, $section)[$level] ?? [];
    }

    public function can(?User $user, Participant $participant, string $sectionKey, string $action): bool
    {
        return in_array($action, $this->actionsFor($user, $participant, $sectionKey), true);
    }

    public function canView(?User $user, Participant $participant, string $sectionKey): bool
    {
        return $this->can($user, $participant, $sectionKey, self::VIEW);
    }

    public function canCreate(?User $user, Participant $participant, string $sectionKey): bool
    {
        return $this->can($user, $participant, $sectionKey, self::CREATE);
    }

    public function canEdit(?User $user, Participant $participant, string $sectionKey): bool
    {
        return $this->can($user, $participant, $sectionKey, self::EDIT);
    }

    public function canDelete(?User $user, Participant $participant, string $sectionKey): bool
    {
        return $this->can($user, $participant, $sectionKey, self::DELETE);
    }

    /** May open the section form: create (empty section) or edit (has data). */
    public function canWrite(?User $user, Participant $participant, string $sectionKey): bool
    {
        return $this->canCreate($user, $participant, $sectionKey) || $this->canEdit($user, $participant, $sectionKey);
    }

    /**
     * @deprecated Summary for older callers: 'none' | 'view' | 'edit' ('edit' = may create or edit).
     */
    public function permissionFor(?User $user, Participant $participant, string $sectionKey): string
    {
        $actions = $this->actionsFor($user, $participant, $sectionKey);

        return match (true) {
            $actions === [] => self::NONE,
            in_array(self::EDIT, $actions, true) || in_array(self::CREATE, $actions, true) => self::EDIT,
            default => self::VIEW,
        };
    }

    /** Section keys the user can view, in template order. @return list<string> */
    public function viewableSections(?User $user, Participant $participant): array
    {
        return array_values(array_filter(
            self::sectionKeys(),
            fn (string $key): bool => $this->canView($user, $participant, $key),
        ));
    }

    /** Sections shown on the public (not logged in) emergency view. @return list<string> */
    public function emergencySections(Participant $participant): array
    {
        if (! config('medixa.public_emergency_view', true)) {
            return [];
        }

        return array_values(array_filter(
            self::sectionKeys(),
            fn (string $key): bool => (bool) config('medixa.sections.'.$key.'.emergency', false)
                && $this->isVisible($participant, $key),
        ));
    }
}
