<?php

namespace App\Crm\Transactions\Filament\Resources\CrmDocuments\Pages;

use App\Crm\Transactions\Filament\Resources\CrmDocuments\CrmDocumentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCrmDocuments extends ListRecords
{
    protected static string $resource = CrmDocumentResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
