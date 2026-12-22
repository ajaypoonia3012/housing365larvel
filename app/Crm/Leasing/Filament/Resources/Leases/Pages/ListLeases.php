<?php

namespace App\Crm\Leasing\Filament\Resources\Leases\Pages;

use App\Crm\Leasing\Filament\Resources\Leases\LeaseResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListLeases extends ListRecords
{
    protected static string $resource = LeaseResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
