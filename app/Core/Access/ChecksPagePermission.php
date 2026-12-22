<?php

namespace App\Core\Access;

trait ChecksPagePermission
{
    abstract protected static function requiredModulePermission(): string;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasModulePermission(static::requiredModulePermission()) ?? false;
    }
}
