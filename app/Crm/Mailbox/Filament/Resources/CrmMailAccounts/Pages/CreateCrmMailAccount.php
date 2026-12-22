<?php

namespace App\Crm\Mailbox\Filament\Resources\CrmMailAccounts\Pages;

use App\Crm\Mailbox\Filament\Resources\CrmMailAccounts\CrmMailAccountResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCrmMailAccount extends CreateRecord
{
    protected static string $resource = CrmMailAccountResource::class;
}
