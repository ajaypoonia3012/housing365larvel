<?php

namespace App\Crm\Mailbox\Filament\Resources\CrmMailAccounts\Pages;

use App\Crm\Mailbox\Filament\Resources\CrmMailAccounts\CrmMailAccountResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCrmMailAccount extends EditRecord
{
    protected static string $resource = CrmMailAccountResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
