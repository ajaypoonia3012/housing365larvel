<?php

namespace App\Cms\Filament\Resources\DdfProperties;

use App\Core\Access\ChecksResourcePermission;
use App\Cms\Filament\Resources\DdfProperties\Pages\ListDdfProperties;
use App\Cms\Filament\Resources\DdfProperties\Pages\ViewDdfProperty;
use App\Cms\Filament\Resources\DdfProperties\Tables\DdfPropertiesTable;
use App\Website\Ddf\Models\DdfProperty;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class DdfPropertyResource extends Resource
{
    use ChecksResourcePermission;

    protected static function requiredModulePermission(): string
    {
        return 'admin.ddf';
    }
    protected static ?string $model = DdfProperty::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::BuildingOffice2;
    protected static \UnitEnum|string|null $navigationGroup = 'Listings & DDF';

    protected static ?string $navigationLabel = 'DDF Listings';

    protected static ?int $navigationSort = 5;

    public static function canCreate(): bool
    {
        return false; // Read-only: listings originate exclusively from CREA DDF feed
    }

    public static function canEdit(Model $record): bool
    {
        return false; // Read-only: prevents accidental tampering with external MLS data
    }

    public static function canDelete(Model $record): bool
    {
        return false; // Prevent manual deletion: reconciliation manages listing lifecycle
    }

    public static function form(\Filament\Schemas\Schema $schema): \Filament\Schemas\Schema
    {
        return \App\Cms\Filament\Resources\DdfProperties\Schemas\DdfPropertyForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DdfPropertiesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDdfProperties::route('/'),
            'view' => ViewDdfProperty::route('/{record}'),
        ];
    }
}
