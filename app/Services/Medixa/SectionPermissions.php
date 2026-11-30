<?php

namespace App\Services\Medixa;

use App\Models\Medixa\Participant;
use App\Models\Medixa\ParticipantAccess;
use App\Models\Medixa\ParticipantSection;
use App\Models\User;

/**
 * The one place that answers "what may this user do with this participant / section".
 *
 * - A user's level on a participant comes from medixa_participant_user (1-4); none = no access.
 * - Each section grants each level 'none' | 'view' | 'edit': the participant's own override
 *   (section.permissions) if set, else the section's default_permissions, else the global
 *   default_permissions in config/medixa.php.
 * - A hidden section (show/hide toggle off) is seen only by managers (level >= manage_level),
 *   so they can switch it back on.
 * - Managers can invite users, change levels, toggle sections and edit the permission matrix.
 */
class SectionPermissions
{
    public const NONE = 'none';

    public const VIEW = 'view';

    public const EDIT = 'edit';

    /** @var array<string, int|null> */
    private array $levelCache = [];

    public function levelFor(?User $user, Participant $participant): ?int
    {
        if (! $user) {
            return null;
        }

        $key = $user->id.':'.$participant->id;

        if (! array_key_exists($key, $this->levelCache)) {
            $level = ParticipantAccess::query()
                ->where('participant_id', $participant->id)
                ->where('user_id', $user->id)
                ->value('level');

            $this->levelCache[$key] = $level === null ? null : (int) $level;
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

    /** @return list<string> */
    public static function sectionKeys(): array
    {
        return array_keys((array) config('medixa.sections', []));
    }

    /** @return array<int, string> level => none|view|edit */
    public static function defaultsFor(string $sectionKey): array
    {
        $defaults = (array) (config('medixa.sections.'.$sectionKey.'.default_permissions')
            ?? config('medixa.default_permissions', []));

        $out = [];
        foreach (array_keys((array) config('medixa.levels', [])) as $level) {
            $out[(int) $level] = (string) ($defaults[$level] ?? self::NONE);
        }

        return $out;
    }

    /** Effective matrix for one section of one participant. @return array<int, string> */
    public function matrixFor(Participant $participant, string $sectionKey, ?ParticipantSection $section = null): array
    {
        $section ??= $participant->sections->firstWhere('section_key', $sectionKey)
            ?? $participant->sections()->where('section_key', $sectionKey)->first();

        $matrix = self::defaultsFor($sectionKey);

        foreach ((array) ($section?->permissions ?? []) as $level => $permission) {
            if (isset($matrix[(int) $level]) && in_array($permission, [self::NONE, self::VIEW, self::EDIT], true)) {
                $matrix[(int) $level] = $permission;
            }
        }

        return $matrix;
    }

    public function isVisible(Participant $participant, string $sectionKey): bool
    {
        $section = $participant->sections->firstWhere('section_key', $sectionKey)
            ?? $participant->sections()->where('section_key', $sectionKey)->first();

        return $section?->is_visible ?? true;
    }

    /** none | view | edit for this user on this section. */
    public function permissionFor(?User $user, Participant $participant, string $sectionKey): string
    {
        if (! array_key_exists($sectionKey, (array) config('medixa.sections', []))) {
            return self::NONE;
        }

        $level = $this->levelFor($user, $participant);
        if ($level === null) {
            return self::NONE;
        }

        if (! $this->isVisible($participant, $sectionKey) && ! $this->canManage($user, $participant)) {
            return self::NONE;
        }

        return $this->matrixFor($participant, $sectionKey)[$level] ?? self::NONE;
    }

    public function canView(?User $user, Participant $participant, string $sectionKey): bool
    {
        return in_array($this->permissionFor($user, $participant, $sectionKey), [self::VIEW, self::EDIT], true);
    }

    public function canEdit(?User $user, Participant $participant, string $sectionKey): bool
    {
        return $this->permissionFor($user, $participant, $sectionKey) === self::EDIT;
    }

    /** Section keys the user can at least view, in config order. @return list<string> */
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
