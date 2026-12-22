<?php

namespace App\Cms\Filament\Resources\DdfLeads;

use App\Core\Access\ChecksResourcePermission;
use App\Cms\Filament\Resources\DdfLeads\Pages\ListDdfLeads;
use App\Cms\Filament\Resources\DdfLeads\Pages\ViewDdfLead;
use App\Cms\Filament\Resources\DdfLeads\Schemas\DdfLeadForm;
use App\Cms\Filament\Resources\DdfLeads\Tables\DdfLeadsTable;
use App\Website\Ddf\Models\DdfLead;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class DdfLeadResource extends Resource
{
    use ChecksResourcePermission;

    protected static function requiredModulePermission(): string
    {
        return 'admin.ddf';
    }
    protected static ?string $model = DdfLead::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Envelope;
    protected static \UnitEnum|string|null $navigationGroup = 'Listings & DDF';

    protected static ?string $navigationLabel = 'Leads';

    protected static ?int $navigationSort = 6;

    public static function canCreate(): bool
    {
        return false; // Read-only: leads originate exclusively from public inquiries
    }

    public static function canEdit(Model $record): bool
    {
        return false; // Read-only audit log
    }

    public static function canDelete(Model $record): bool
    {
        return false; // Retain privacy-compliant audit records
    }

    public static function form(Schema $schema): Schema
    {
        return DdfLeadForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DdfLeadsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDdfLeads::route('/'),
            'view' => ViewDdfLead::route('/{record}'),
        ];
    }
}
