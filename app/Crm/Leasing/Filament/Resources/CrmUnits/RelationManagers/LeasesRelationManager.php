<?php

namespace App\Crm\Leasing\Filament\Resources\CrmUnits\RelationManagers;

use App\Crm\Leasing\Filament\Resources\Leases\LeaseResource;
use App\Crm\Leasing\Models\Lease;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LeasesRelationManager extends RelationManager
{
    protected static string $relationship = 'leases';

    protected static ?string $title = 'Occupying Residents & Leases';

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('tenants'))
            ->recordTitleAttribute('lease_number')
            ->columns([
                TextColumn::make('lease_number')
                    ->label('Lease #')
                    ->weight('bold')
                    ->searchable(),
                TextColumn::make('residents_summary')
                    ->label('Occupying Residents')
                    ->getStateUsing(fn (Lease $record): string => $record->tenants
                        ->map(fn ($t) => $t->full_name . ' (' . ucfirst(str_replace('_', ' ', (string) ($t->pivot->role ?? 'tenant'))) . ')')
                        ->join(', ') ?: 'No residents attached')
                    ->wrap(),
                TextColumn::make('monthly_rent')->money('USD'),
                TextColumn::make('start_date')->date('M d, Y'),
                TextColumn::make('end_date')->date('M d, Y')->placeholder('Month-to-Month'),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => Lease::statuses()[$state] ?? ucfirst((string) $state))
                    ->color(fn (?string $state): string => match ($state) {
                        Lease::STATUS_ACTIVE => 'success',
                        Lease::STATUS_PENDING_SIGNATURE => 'warning',
                        default => 'gray',
                    }),
            ])
            ->defaultSort('start_date', 'desc')
            ->recordActions([
                Action::make('openLease')
                    ->label('Open Lease')
                    ->icon(Heroicon::ArrowTopRightOnSquare)
                    ->url(fn (Lease $record): string => LeaseResource::getUrl('edit', ['record' => $record])),
            ]);
    }
}
