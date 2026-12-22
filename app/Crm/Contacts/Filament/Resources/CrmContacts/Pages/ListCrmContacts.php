<?php

namespace App\Crm\Contacts\Filament\Resources\CrmContacts\Pages;

use App\Crm\Contacts\Filament\Resources\CrmContacts\CrmContactResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCrmContacts extends ListRecords
{
    protected static string $resource = CrmContactResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
