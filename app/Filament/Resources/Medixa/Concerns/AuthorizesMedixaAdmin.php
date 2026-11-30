<?php

namespace App\Filament\Resources\Medixa\Concerns;

use App\Models\User;

/**
 * Medixa records are care accounts tied to health data, so only admins who can write
 * (super admin / admin) see them. Support staff do not.
 */
trait AuthorizesMedixaAdmin
{
    protected static function medixaAdmin(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->admin_role?->canWrite() ?? false);
    }

    public static function canViewAny(): bool
    {
        return static::medixaAdmin();
    }

    public static function canView($record): bool
    {
        return static::medixaAdmin();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return static::medixaAdmin();
    }

    public static function canDelete($record): bool
    {
        return static::medixaAdmin();
    }

    public static function canRestore($record): bool
    {
        return static::medixaAdmin();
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
