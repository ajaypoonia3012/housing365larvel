<?php

namespace App\Crm\Transactions\Filament\Resources\CrmFormPackets\Pages;

use App\Crm\Transactions\Filament\Resources\CrmFormPackets\CrmFormPacketResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCrmFormPacket extends EditRecord
{
    protected static string $resource = CrmFormPacketResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
