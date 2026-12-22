<?php

namespace App\Crm\Transactions\Filament\Resources\CrmFormPackets\Pages;

use App\Crm\Transactions\Filament\Resources\CrmFormPackets\CrmFormPacketResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCrmFormPackets extends ListRecords
{
    protected static string $resource = CrmFormPacketResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
