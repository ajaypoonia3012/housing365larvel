<?php

namespace App\Portal\Filament\Resources\PortalOwnerStatements;

use App\Portal\Filament\Resources\PortalOwnerStatements\Pages\ListPortalOwnerStatements;
use App\Crm\Accounting\Models\OwnerStatement;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PortalOwnerStatementResource extends Resource
{
    protected static ?string $model = OwnerStatement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::DocumentChartBar;

    protected static ?string $navigationLabel = 'Owner Statements';

    protected static ?string $modelLabel = 'Owner Statement';

    protected static ?int $navigationSort = 4;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user && ($user->isOwner() || $user->isBrokerOrAdmin());
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();
        $contact = $user?->contact;

        if (! $user) {
            return parent::getEloquentQuery()->whereRaw('1 = 0');
        }

        if ($user->isBrokerOrAdmin()) {
            return parent::getEloquentQuery()->with(['property']);
        }

        if (! $contact) {
            return parent::getEloquentQuery()->whereRaw('1 = 0');
        }

        return parent::getEloquentQuery()
            ->with(['property'])
            ->where('owner_contact_id', $contact->id)
            ->whereIn('status', [OwnerStatement::STATUS_PUBLISHED, OwnerStatement::STATUS_PAID]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('statement_number')->weight('bold'),
                TextColumn::make('property.title')->label('Property'),
                TextColumn::make('period_start')->date('M d, Y'),
                TextColumn::make('period_end')->date('M d, Y'),
                TextColumn::make('gross_income')->money('USD'),
                TextColumn::make('total_expenses')->money('USD'),
                TextColumn::make('management_fee')->money('USD'),
                TextColumn::make('net_payout')->money('USD')->weight('bold'),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => OwnerStatement::statuses()[$state] ?? ucfirst((string) $state))
                    ->color(fn (?string $state): string => $state === OwnerStatement::STATUS_PAID ? 'success' : 'info'),
            ])
            ->recordActions([
                Action::make('downloadPdf')
                    ->label('Download PDF')
                    ->icon(Heroicon::ArrowDownTray)
                    ->url(fn (OwnerStatement $record): string => route('crm.statements.pdf', $record))
                    ->openUrlInNewTab(),
            ])
            ->defaultSort('period_end', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPortalOwnerStatements::route('/'),
        ];
    }
}
