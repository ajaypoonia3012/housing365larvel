<?php

namespace App\Cms\Filament\Resources\Pages;

use App\Core\Access\ChecksResourcePermission;
use App\Cms\Filament\Resources\Pages\Pages\CreatePage;
use App\Cms\Filament\Resources\Pages\Pages\EditPage;
use App\Cms\Filament\Resources\Pages\Pages\ListPages;
use App\Cms\Filament\Resources\Pages\Schemas\PageForm;
use App\Cms\Filament\Resources\Pages\Tables\PagesTable;
use App\Cms\Models\Page;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class PageResource extends Resource
{
    use ChecksResourcePermission;

    protected static function requiredModulePermission(): string
    {
        return 'admin.pages';
    }
    protected static ?string $model = Page::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::DocumentDuplicate;

    protected static \UnitEnum|string|null $navigationGroup = 'Site Content';

    public static function form(Schema $schema): Schema
    {
        return PageForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PagesTable::configure($table);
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
            'index' => ListPages::route('/'),
            'create' => CreatePage::route('/create'),
            'edit' => EditPage::route('/{record}/edit'),
        ];
    }
}
