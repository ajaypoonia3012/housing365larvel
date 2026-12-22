<?php

namespace App\Cms\Filament\Resources\MarketTrends;

use App\Cms\Filament\Resources\MarketTrends\Pages\CreateMarketTrend;
use App\Cms\Filament\Resources\MarketTrends\Pages\EditMarketTrend;
use App\Cms\Filament\Resources\MarketTrends\Pages\ListMarketTrends;
use App\Cms\Filament\Resources\MarketTrends\Schemas\MarketTrendForm;
use App\Cms\Filament\Resources\MarketTrends\Tables\MarketTrendsTable;
use App\Cms\Models\MarketTrendSnapshot;
use App\Core\Access\ChecksResourcePermission;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class MarketTrendResource extends Resource
{
    use ChecksResourcePermission;

    protected static function requiredModulePermission(): string
    {
        return 'admin.city_locations';
    }

    protected static ?string $model = MarketTrendSnapshot::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::PresentationChartLine;

    protected static \UnitEnum|string|null $navigationGroup = 'Site Content';

    protected static ?string $navigationLabel = 'Market Trends (ON/GTA)';

    protected static ?string $modelLabel = 'Market Trend Snapshot';

    protected static ?string $pluralModelLabel = 'Market Trends (ON/GTA)';

    protected static ?int $navigationSort = 12;

    public static function form(Schema $schema): Schema
    {
        return MarketTrendForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MarketTrendsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMarketTrends::route('/'),
            'create' => CreateMarketTrend::route('/create'),
            'edit' => EditMarketTrend::route('/{record}/edit'),
        ];
    }
}
