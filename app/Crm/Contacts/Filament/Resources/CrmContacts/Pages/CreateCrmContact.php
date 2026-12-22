<?php

namespace App\Crm\Contacts\Filament\Resources\CrmContacts\Pages;

use App\Crm\Contacts\Filament\Resources\CrmContacts\CrmContactResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCrmContact extends CreateRecord
{
    protected static string $resource = CrmContactResource::class;
}
