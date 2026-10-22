<?php

namespace App\Filament\Resources\DdfLeads;

use App\Filament\Resources\DdfLeads\Pages\ListDdfLeads;
use App\Filament\Resources\DdfLeads\Pages\ViewDdfLead;
use App\Filament\Resources\DdfLeads\Schemas\DdfLeadForm;
use App\Filament\Resources\DdfLeads\Tables\DdfLeadsTable;
use App\Models\Ddf\DdfLead;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class DdfLeadResource extends Resource
{
    protected static ?string $model = DdfLead::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Envelope;

    protected static \UnitEnum|string|null $navigationGroup = 'DDF Management';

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
