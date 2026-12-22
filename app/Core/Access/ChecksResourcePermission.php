<?php

namespace App\Core\Access;

use Illuminate\Database\Eloquent\Model;

trait ChecksResourcePermission
{
    abstract protected static function requiredModulePermission(): string;

    protected static function hasRequiredModulePermission(): bool
    {
        return auth()->user()?->hasModulePermission(static::requiredModulePermission()) ?? false;
    }

    public static function canViewAny(): bool
    {
        return static::hasRequiredModulePermission() && parent::canViewAny();
    }

    public static function canView(Model $record): bool
    {
        return static::hasRequiredModulePermission() && parent::canView($record);
    }

    public static function canCreate(): bool
    {
        return static::hasRequiredModulePermission() && parent::canCreate();
    }

    public static function canEdit(Model $record): bool
    {
        return static::hasRequiredModulePermission() && parent::canEdit($record);
    }

    public static function canDelete(Model $record): bool
    {
        return static::hasRequiredModulePermission() && parent::canDelete($record);
    }

    public static function canDeleteAny(): bool
    {
        return static::hasRequiredModulePermission() && parent::canDeleteAny();
    }
}
