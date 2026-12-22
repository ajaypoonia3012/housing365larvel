<?php

namespace App\Cms\Filament\Resources\MarketTrends\Tables;

use App\Website\Services\OntarioMarketTrendsService;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class MarketTrendsTable
{
    public static function configure(Table $table): Table
    {
        $service = app(OntarioMarketTrendsService::class);
        $municipalities = collect($service->municipalities())
            ->mapWithKeys(fn (array $m, string $slug): array => [$slug => $m['name']])
            ->all();

        return $table
            ->defaultSort('period_month', 'desc')
            ->columns([
                TextColumn::make('period_month')
                    ->label('Period')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('municipality_name')
                    ->label('Municipality')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('community_name')
                    ->label('Community')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('property_type')
                    ->label('Type')
                    ->badge(),
                TextColumn::make('median_rent')
                    ->label('Median Rent')
                    ->money('CAD')
                    ->sortable(),
                TextColumn::make('avg_dom')
                    ->label('Avg DOM')
                    ->numeric(decimalPlaces: 1)
                    ->suffix(' d')
                    ->sortable(),
                TextColumn::make('active_listings')
                    ->label('Active')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('leased_listings')
                    ->label('Leased')
                    ->numeric()
                    ->sortable(),
                IconColumn::make('blend_live_data')
                    ->label('Live Blend')
                    ->boolean(),
                IconColumn::make('is_published')
                    ->label('Published')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('municipality_slug')
                    ->label('Municipality')
                    ->options($municipalities),
                SelectFilter::make('property_type')
                    ->options(
                        collect($service->propertyTypes())
                            ->mapWithKeys(fn (array $t, string $k): array => [$k => $t['label']])
                            ->all()
                    ),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
