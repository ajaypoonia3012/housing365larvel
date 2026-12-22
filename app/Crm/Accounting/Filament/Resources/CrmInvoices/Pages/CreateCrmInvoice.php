<?php

namespace App\Crm\Accounting\Filament\Resources\CrmInvoices\Pages;

use App\Crm\Accounting\Filament\Resources\CrmInvoices\CrmInvoiceResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCrmInvoice extends CreateRecord
{
    protected static string $resource = CrmInvoiceResource::class;
}
