<?php

namespace App\Cms\Filament\Resources\Settings;

use App\Core\Access\ChecksResourcePermission;
use App\Cms\Filament\Resources\Settings\Pages\CreateSetting;
use App\Cms\Filament\Resources\Settings\Pages\EditSetting;
use App\Cms\Filament\Resources\Settings\Pages\ListSettings;
use App\Cms\Filament\Resources\Settings\Schemas\SettingForm;
use App\Cms\Filament\Resources\Settings\Tables\SettingsTable;
use App\Core\Models\Setting;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class SettingResource extends Resource
{
    use ChecksResourcePermission;

    protected static function requiredModulePermission(): string
    {
        return 'admin.settings';
    }
    protected static ?string $model = Setting::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Cog6Tooth;

    protected static \UnitEnum|string|null $navigationGroup = 'System';

    public static function form(Schema $schema): Schema
    {
        return SettingForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SettingsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSettings::route('/'),
            'create' => CreateSetting::route('/create'),
            'edit' => EditSetting::route('/{record}/edit'),
        ];
    }
}
