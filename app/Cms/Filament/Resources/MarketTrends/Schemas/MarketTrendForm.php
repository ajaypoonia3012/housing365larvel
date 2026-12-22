<?php

namespace App\Cms\Filament\Resources\MarketTrends\Schemas;

use App\Website\Services\OntarioMarketTrendsService;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class MarketTrendForm
{
    public static function configure(Schema $schema): Schema
    {
        $service = app(OntarioMarketTrendsService::class);
        $municipalities = collect($service->municipalities())
            ->mapWithKeys(fn (array $m, string $slug): array => [$slug => $m['name']])
            ->all();
        $types = collect($service->propertyTypes())
            ->mapWithKeys(fn (array $t, string $key): array => [$key => $t['label']])
            ->all();

        return $schema
            ->components([
                Select::make('municipality_slug')
                    ->label('Municipality (Ontario / GTA)')
                    ->options($municipalities)
                    ->required()
                    ->live()
                    ->afterStateUpdated(function ($state, callable $set) use ($municipalities): void {
                        if (isset($municipalities[$state])) {
                            $set('municipality_name', $municipalities[$state]);
                        }
                    }),
                TextInput::make('municipality_name')
                    ->required()
                    ->maxLength(100),
                TextInput::make('community_name')
                    ->required()
                    ->default('All Communities')
                    ->maxLength(120)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function ($state, callable $set, $record): void {
                        if (! $record && filled($state)) {
                            $set('community_slug', Str::slug($state) ?: 'all');
                        }
                    }),
                TextInput::make('community_slug')
                    ->default('all')
                    ->maxLength(80)
                    ->helperText('Use "all" for municipality-wide aggregate, or community slug (auto-generated from name if left blank).'),
                Select::make('property_type')
                    ->options($types)
                    ->required()
                    ->default('All'),
                TextInput::make('period_month')
                    ->label('Period Month (YYYY-MM)')
                    ->required()
                    ->regex('/^\d{4}-\d{2}$/')
                    ->default(fn (): string => now()->format('Y-m')),
                TextInput::make('median_rent')
                    ->label('Median Monthly Rent ($)')
                    ->numeric()
                    ->required(),
                TextInput::make('median_price')
                    ->label('Median Benchmark Price ($)')
                    ->numeric(),
                TextInput::make('avg_dom')
                    ->label('Avg Days on Market (DOM)')
                    ->numeric()
                    ->required()
                    ->default(16.0),
                TextInput::make('new_listings')
                    ->numeric()
                    ->required()
                    ->default(0),
                TextInput::make('active_listings')
                    ->numeric()
                    ->required()
                    ->default(0),
                TextInput::make('leased_listings')
                    ->numeric()
                    ->required()
                    ->default(0),
                TextInput::make('gross_yield_pct')
                    ->label('Gross Rental Yield (%)')
                    ->numeric(),
                Toggle::make('blend_live_data')
                    ->label('Auto-blend with live Housing365 DB & DDF listings')
                    ->default(true),
                Toggle::make('is_published')
                    ->label('Published on /market-trends')
                    ->default(true),
            ]);
    }
}
