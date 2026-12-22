<?php

namespace App\Crm\Transactions\Filament\Resources\CrmFormTemplates\Pages;

use App\Crm\Transactions\Filament\Resources\CrmFormTemplates\CrmFormTemplateResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCrmFormTemplates extends ListRecords
{
    protected static string $resource = CrmFormTemplateResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
