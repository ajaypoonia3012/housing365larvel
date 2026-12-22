<?php

namespace App\Crm\Contacts\Filament\Resources\CrmContacts\Pages;

use App\Crm\Contacts\Filament\Resources\CrmContacts\CrmContactResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCrmContact extends EditRecord
{
    protected static string $resource = CrmContactResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
