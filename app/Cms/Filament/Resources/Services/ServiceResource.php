<?php

namespace App\Cms\Filament\Resources\Services;

use App\Core\Access\ChecksResourcePermission;
use App\Cms\Filament\Resources\Services\Pages\CreateService;
use App\Cms\Filament\Resources\Services\Pages\EditService;
use App\Cms\Filament\Resources\Services\Pages\ListServices;
use App\Cms\Filament\Resources\Services\Schemas\ServiceForm;
use App\Cms\Filament\Resources\Services\Tables\ServicesTable;
use App\Cms\Models\Service;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ServiceResource extends Resource
{
    use ChecksResourcePermission;

    protected static function requiredModulePermission(): string
    {
        return 'admin.services';
    }
    protected static ?string $model = Service::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Briefcase;

    protected static \UnitEnum|string|null $navigationGroup = 'Site Content';

    public static function form(Schema $schema): Schema
    {
        return ServiceForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ServicesTable::configure($table);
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
            'index' => ListServices::route('/'),
            'create' => CreateService::route('/create'),
            'edit' => EditService::route('/{record}/edit'),
        ];
    }
}
