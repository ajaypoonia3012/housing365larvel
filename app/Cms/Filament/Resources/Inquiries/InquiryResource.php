<?php

namespace App\Cms\Filament\Resources\Inquiries;

use App\Core\Access\ChecksResourcePermission;
use App\Cms\Filament\Resources\Inquiries\Pages\CreateInquiry;
use App\Cms\Filament\Resources\Inquiries\Pages\EditInquiry;
use App\Cms\Filament\Resources\Inquiries\Pages\ListInquiries;
use App\Cms\Filament\Resources\Inquiries\Schemas\InquiryForm;
use App\Cms\Filament\Resources\Inquiries\Tables\InquiriesTable;
use App\Core\Models\Inquiry;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class InquiryResource extends Resource
{
    use ChecksResourcePermission;

    protected static function requiredModulePermission(): string
    {
        return 'admin.inquiries';
    }
    protected static ?string $model = Inquiry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ChatBubbleLeftRight;

    protected static \UnitEnum|string|null $navigationGroup = 'Leads & Hiring';

    protected static ?string $navigationLabel = 'Inquiries & Leads';

    protected static ?string $modelLabel = 'Lead / Inquiry';

    protected static ?string $pluralModelLabel = 'Inquiries & Leads';

    public static function getNavigationBadge(): ?string
    {
        $count = static::getModel()::where('stage', 'new')->orWhere('status', 'new')->count();
        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'info';
    }

    public static function form(Schema $schema): Schema
    {
        return InquiryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return InquiriesTable::configure($table);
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
            'index' => ListInquiries::route('/'),
            'create' => CreateInquiry::route('/create'),
            'edit' => EditInquiry::route('/{record}/edit'),
        ];
    }
}
