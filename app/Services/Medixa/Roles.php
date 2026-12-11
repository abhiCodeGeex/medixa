<?php

namespace App\Services\Medixa;

/**
 * Roles a person can hold on a participant (directly, or through an organisation / team):
 * Family, Carer, Doctor, Manager (config('medixa.roles')), plus an "Edit Profile" tick (can_edit).
 *
 * Family / Carer / Doctor see the sections ticked for their role; Manager sees every section,
 * edits everything and manages access. When someone holds both a direct and a team role the
 * stronger one applies (Manager > Doctor > Carer > Family), and Edit Profile if either has it.
 */
final class Roles
{
    public const FAMILY = 'family';

    public const CARER = 'carer';

    public const DOCTOR = 'doctor';

    public const MANAGER = 'manager';

    /** Weakest first. */
    public const ALL = [self::FAMILY, self::CARER, self::DOCTOR, self::MANAGER];

    /** Roles that have a tick box per section (managers always see everything). */
    public const AUDIENCES = [self::FAMILY, self::CARER, self::DOCTOR];

    /** @return array<string, string> role => label, weakest first */
    public static function options(): array
    {
        $labels = (array) config('medixa.roles', []);
        $out = [];
        foreach (self::ALL as $role) {
            $out[$role] = (string) ($labels[$role] ?? ucfirst($role));
        }

        return $out;
    }

    public static function label(?string $role): string
    {
        return $role === null || $role === '' ? '' : (self::options()[$role] ?? ucfirst($role));
    }

    /** "Doctor" or "Doctor · Edit Profile" (managers always edit, so no suffix). */
    public static function describe(?string $role, bool $canEdit): string
    {
        $label = self::label($role);

        return $canEdit && $role !== self::MANAGER && $label !== '' ? $label.' · Edit Profile' : $label;
    }

    /** "Doctor" or "Doctor with Edit Profile" - for sentences ("as Doctor with Edit Profile"). */
    public static function phrase(?string $role, bool $canEdit): string
    {
        $label = self::label($role);

        return $canEdit && $role !== self::MANAGER && $label !== '' ? $label.' with Edit Profile' : $label;
    }

    public static function isValid(mixed $role): bool
    {
        return is_string($role) && in_array($role, self::ALL, true);
    }

    /** 1 (Family) .. 4 (Manager); 0 for none / unknown. */
    public static function rank(?string $role): int
    {
        $index = array_search($role, self::ALL, true);

        return $index === false ? 0 : $index + 1;
    }

    /** The stronger of two roles (null when both are null). */
    public static function stronger(?string $a, ?string $b): ?string
    {
        $a = self::isValid($a) ? $a : null;
        $b = self::isValid($b) ? $b : null;

        return self::rank($a) >= self::rank($b) ? $a : $b;
    }

    /**
     * Conversion of the former access levels (1-4).
     * 1 -> Family, 2 -> Carer, 3 -> Doctor with Edit Profile, 4 -> Manager (with Edit Profile).
     *
     * @return array{0: string, 1: bool} [role, can_edit]
     */
    public static function fromLevel(int|string|null $level): array
    {
        return match ((int) $level) {
            2 => [self::CARER, false],
            3 => [self::DOCTOR, true],
            4 => [self::MANAGER, true],
            default => [self::FAMILY, false],
        };
    }

    /** Validation rule list for a role input. */
    public static function rule(): string
    {
        return 'in:'.implode(',', self::ALL);
    }
}
