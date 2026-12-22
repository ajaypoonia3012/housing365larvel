<?php

namespace App\Crm\Mailbox\Filament\Resources\CrmMailAccounts\Pages;

use App\Crm\Mailbox\Filament\Resources\CrmMailAccounts\CrmMailAccountResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCrmMailAccounts extends ListRecords
{
    protected static string $resource = CrmMailAccountResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Add Mailbox Account'),
        ];
    }
}
