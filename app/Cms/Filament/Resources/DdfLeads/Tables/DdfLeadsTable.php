<?php

namespace App\Cms\Filament\Resources\DdfLeads\Tables;

use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class DdfLeadsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),
                TextColumn::make('listing_key')
                    ->label('Listing Key')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('brokerage_name')
                    ->label('Listing Brokerage')
                    ->searchable()
                    ->limit(30),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'sent' => 'success',
                        'pending' => 'warning',
                        'disabled' => 'gray',
                        'failed' => 'danger',
                        default => 'gray',
                    }),
                IconColumn::make('consent_given')
                    ->label('Consent')
                    ->boolean(),
                TextColumn::make('consent_version')
                    ->label('Version')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Received At')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'disabled' => 'Disabled (Pre-Approval Captured)',
                        'pending' => 'Pending Outbound',
                        'sent' => 'Sent to Brokerage',
                        'failed' => 'Failed Outbound',
                    ]),
            ])
            ->actions([
                ViewAction::make(),
            ])
            ->bulkActions([]);
    }
}
