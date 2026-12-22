<?php

namespace App\Crm\Leasing\Filament\Resources\CrmUnits\Pages;

use App\Crm\Leasing\Filament\Resources\CrmUnits\CrmUnitResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCrmUnits extends ListRecords
{
    protected static string $resource = CrmUnitResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
