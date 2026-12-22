<?php

namespace App\Crm\Accounting\Filament\Resources\CrmInvoices\Pages;

use App\Crm\Accounting\Filament\Resources\CrmInvoices\CrmInvoiceResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCrmInvoice extends EditRecord
{
    protected static string $resource = CrmInvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
