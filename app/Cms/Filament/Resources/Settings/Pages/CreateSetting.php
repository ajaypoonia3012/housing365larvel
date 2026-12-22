<?php

namespace App\Cms\Filament\Resources\Settings\Pages;

use App\Cms\Filament\Resources\Settings\SettingResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSetting extends CreateRecord
{
    protected static string $resource = SettingResource::class;
}
