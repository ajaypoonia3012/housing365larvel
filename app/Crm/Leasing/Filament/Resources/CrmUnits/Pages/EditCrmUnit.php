<?php

namespace App\Crm\Leasing\Filament\Resources\CrmUnits\Pages;

use App\Crm\Leasing\Filament\Resources\CrmUnits\CrmUnitResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCrmUnit extends EditRecord
{
    protected static string $resource = CrmUnitResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
