<?php

namespace App\Cms\Filament\Resources\DdfProperties\Tables;

use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class DdfPropertiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('listing_key')
                    ->label('Listing Key')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('listing_id')
                    ->label('MLS® #')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('city')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('province_or_state')
                    ->label('Province')
                    ->searchable(),
                TextColumn::make('price')
                    ->money('CAD')
                    ->sortable(),
                TextColumn::make('bedrooms_total')
                    ->label('Beds')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('standard_status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Active' => 'success',
                        'Withdrawn' => 'danger',
                        'Expired' => 'warning',
                        default => 'gray',
                    }),
                IconColumn::make('is_published')
                    ->label('Published')
                    ->boolean(),
                TextColumn::make('list_office_name')
                    ->label('Brokerage')
                    ->limit(25)
                    ->searchable(),
                TextColumn::make('modification_timestamp')
                    ->label('Modified')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('last_synced_at')
                    ->label('Last Synced')
                    ->dateTime()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('standard_status')
                    ->options([
                        'Active' => 'Active',
                        'Withdrawn' => 'Withdrawn',
                        'Expired' => 'Expired',
                        'Closed' => 'Closed',
                    ]),
                SelectFilter::make('is_published')
                    ->options([
                        '1' => 'Published',
                        '0' => 'Unpublished',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
