<?php

namespace App\Cms\Filament\Resources\Properties;

use App\Core\Access\ChecksResourcePermission;
use App\Cms\Filament\Resources\Properties\Pages\CreateProperty;
use App\Cms\Filament\Resources\Properties\Pages\EditProperty;
use App\Cms\Filament\Resources\Properties\Pages\ListProperties;
use App\Cms\Filament\Resources\Properties\Schemas\PropertyForm;
use App\Cms\Filament\Resources\Properties\Tables\PropertiesTable;
use App\Core\Models\Property;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class PropertyResource extends Resource
{
    use ChecksResourcePermission;

    protected static function requiredModulePermission(): string
    {
        return 'admin.properties';
    }
    protected static ?string $model = Property::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::HomeModern;

    protected static \UnitEnum|string|null $navigationGroup = 'Listings & DDF';

    public static function form(Schema $schema): Schema
    {
        return PropertyForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PropertiesTable::configure($table);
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
            'index' => ListProperties::route('/'),
            'create' => CreateProperty::route('/create'),
            'edit' => EditProperty::route('/{record}/edit'),
        ];
    }
}
