<?php

namespace App\Portal\Filament\Resources\PortalWorkOrders\Pages;

use App\Portal\Filament\Resources\PortalWorkOrders\PortalWorkOrderResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPortalWorkOrders extends ListRecords
{
    protected static string $resource = PortalWorkOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Submit Request'),
        ];
    }
}
