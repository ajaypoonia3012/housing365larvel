<?php

namespace App\Cms\Filament\Resources\MarketTrends\Pages;

use App\Cms\Filament\Resources\MarketTrends\MarketTrendResource;
use App\Website\Services\OntarioMarketTrendsService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListMarketTrends extends ListRecords
{
    protected static string $resource = MarketTrendResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('view_public_trends')
                ->label('View /market-trends')
                ->icon(Heroicon::ArrowTopRightOnSquare)
                ->color('gray')
                ->url(route('market-trends.index'))
                ->openUrlInNewTab(),
            Action::make('refresh_ontario_baseline')
                ->label('Seed Ontario/GTA Baseline')
                ->icon(Heroicon::ArrowPath)
                ->color('info')
                ->requiresConfirmation()
                ->action(function (OntarioMarketTrendsService $service): void {
                    $count = $service->seedBaselineSnapshots();
                    Notification::make()
                        ->title('Ontario / GTA Market Baseline Synced')
                        ->body("Upserted {$count} historical monthly snapshots across Ontario municipalities.")
                        ->success()
                        ->send();
                }),
            CreateAction::make(),
        ];
    }
}
