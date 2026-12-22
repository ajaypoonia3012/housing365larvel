<?php

namespace App\Cms\Filament\Resources\Faqs;

use App\Core\Access\ChecksResourcePermission;
use App\Cms\Filament\Resources\Faqs\Pages\CreateFaq;
use App\Cms\Filament\Resources\Faqs\Pages\EditFaq;
use App\Cms\Filament\Resources\Faqs\Pages\ListFaqs;
use App\Cms\Filament\Resources\Faqs\Schemas\FaqForm;
use App\Cms\Filament\Resources\Faqs\Tables\FaqsTable;
use App\Cms\Models\Faq;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class FaqResource extends Resource
{
    use ChecksResourcePermission;

    protected static function requiredModulePermission(): string
    {
        return 'admin.faqs';
    }
    protected static ?string $model = Faq::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::QuestionMarkCircle;

    protected static \UnitEnum|string|null $navigationGroup = 'Site Content';

    public static function form(Schema $schema): Schema
    {
        return FaqForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FaqsTable::configure($table);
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
            'index' => ListFaqs::route('/'),
            'create' => CreateFaq::route('/create'),
            'edit' => EditFaq::route('/{record}/edit'),
        ];
    }
}
