<?php

namespace App\Crm\Accounting\Filament\Resources\OwnerStatements;

use App\Core\Access\ChecksResourcePermission;
use App\Crm\Accounting\Filament\Resources\OwnerStatements\Pages\ListOwnerStatements;
use App\Crm\Accounting\Models\OwnerStatement;
use App\Crm\Accounting\Services\AccountingService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

class OwnerStatementResource extends Resource
{
    use ChecksResourcePermission;

    protected static function requiredModulePermission(): string
    {
        return 'crm.owner_statements';
    }
    protected static ?string $model = OwnerStatement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::DocumentChartBar;
    protected static \UnitEnum|string|null $navigationGroup = 'Accounting';

    protected static ?string $navigationLabel = 'Owner Statements';

    protected static ?int $navigationSort = 3;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['owner', 'property']))
            ->columns([
                TextColumn::make('statement_number')->searchable()->weight('bold'),
                TextColumn::make('owner.full_name')->label('Owner')->searchable(['first_name', 'last_name']),
                TextColumn::make('property.title')->label('Property')->limit(24),
                TextColumn::make('period_start')->date('M d, Y'),
                TextColumn::make('period_end')->date('M d, Y'),
                TextColumn::make('gross_income')->money('USD'),
                TextColumn::make('total_expenses')->money('USD'),
                TextColumn::make('management_fee')->money('USD'),
                TextColumn::make('net_payout')->money('USD')->weight('bold'),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => OwnerStatement::statuses()[$state] ?? ucfirst((string) $state))
                    ->color(fn (?string $state): string => match ($state) {
                        OwnerStatement::STATUS_PAID => 'success',
                        OwnerStatement::STATUS_PUBLISHED => 'info',
                        default => 'warning',
                    }),
            ])
            ->defaultSort('period_end', 'desc')
            ->filters([
                SelectFilter::make('status')->options(OwnerStatement::statuses()),
            ])
            ->recordActions([
                Action::make('downloadPdf')
                    ->label('PDF')
                    ->icon(Heroicon::ArrowDownTray)
                    ->color('gray')
                    ->url(fn (OwnerStatement $record): string => route('crm.statements.pdf', $record))
                    ->openUrlInNewTab(),
                Action::make('publish')
                    ->label('Publish to Portal')
                    ->icon(Heroicon::PaperAirplane)
                    ->color('info')
                    ->visible(fn (OwnerStatement $record): bool => $record->status === OwnerStatement::STATUS_DRAFT && (auth()->user()?->can('update', $record) ?? false))
                    ->action(function (OwnerStatement $record, AccountingService $accounting): void {
                        Gate::authorize('update', $record);
                        $accounting->publishStatement($record, auth()->user());
                        Notification::make()->title('Statement published to Owner Portal')->success()->send();
                    }),
                Action::make('markPaid')
                    ->label('Mark Disbursed')
                    ->icon(Heroicon::CheckBadge)
                    ->color('success')
                    ->visible(fn (OwnerStatement $record): bool => $record->status === OwnerStatement::STATUS_PUBLISHED && (auth()->user()?->can('update', $record) ?? false))
                    ->action(function (OwnerStatement $record, AccountingService $accounting): void {
                        Gate::authorize('update', $record);
                        $accounting->markStatementPaid($record, auth()->user());
                        Notification::make()->title('Owner payout marked as disbursed')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOwnerStatements::route('/'),
        ];
    }
}
