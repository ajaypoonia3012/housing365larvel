<?php

namespace App\Cms\Filament\Resources\CityLocations;

use App\Core\Access\ChecksResourcePermission;
use App\Cms\Filament\Resources\CityLocations\Pages\CreateCityLocation;
use App\Cms\Filament\Resources\CityLocations\Pages\EditCityLocation;
use App\Cms\Filament\Resources\CityLocations\Pages\ListCityLocations;
use App\Cms\Filament\Resources\CityLocations\Schemas\CityLocationForm;
use App\Cms\Filament\Resources\CityLocations\Tables\CityLocationsTable;
use App\Cms\Models\CityLocation;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CityLocationResource extends Resource
{
    use ChecksResourcePermission;

    protected static function requiredModulePermission(): string
    {
        return 'admin.city_locations';
    }
    protected static ?string $model = CityLocation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::MapPin;

    protected static \UnitEnum|string|null $navigationGroup = 'Site Content';

    public static function form(Schema $schema): Schema
    {
        return CityLocationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CityLocationsTable::configure($table);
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
            'index' => ListCityLocations::route('/'),
            'create' => CreateCityLocation::route('/create'),
            'edit' => EditCityLocation::route('/{record}/edit'),
        ];
    }
}
