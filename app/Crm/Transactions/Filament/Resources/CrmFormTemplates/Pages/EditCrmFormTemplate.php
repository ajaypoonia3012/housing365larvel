<?php

namespace App\Crm\Transactions\Filament\Resources\CrmFormTemplates\Pages;

use App\Crm\Transactions\Filament\Resources\CrmFormTemplates\CrmFormTemplateResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCrmFormTemplate extends EditRecord
{
    protected static string $resource = CrmFormTemplateResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
