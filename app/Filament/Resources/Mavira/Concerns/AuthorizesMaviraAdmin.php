<?php

namespace App\Filament\Resources\Mavira\Concerns;

use App\Models\User;

/**
 * Mavira Health records are care accounts tied to health data, so only admins who can write
 * (super admin / admin) see them. Support staff do not.
 */
trait AuthorizesMaviraAdmin
{
    protected static function maviraAdmin(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->admin_role?->canWrite() ?? false);
    }

    public static function canViewAny(): bool
    {
        return static::maviraAdmin();
    }

    public static function canView($record): bool
    {
        return static::maviraAdmin();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return static::maviraAdmin();
    }

    public static function canDelete($record): bool
    {
        return static::maviraAdmin();
    }

    public static function canRestore($record): bool
    {
        return static::maviraAdmin();
    }

    public static function canForceDelete($record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function canForceDeleteAny(): bool
    {
        return false;
    }

    public static function canRestoreAny(): bool
    {
        return false;
    }
}
