<?php

namespace App\Crm\Leasing\Filament\Resources\CrmManagersLogs\Pages;

use App\Crm\Leasing\Filament\Resources\CrmManagersLogs\CrmManagersLogResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCrmManagersLogs extends ListRecords
{
    protected static string $resource = CrmManagersLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('New Locked Log Entry'),
        ];
    }
}
