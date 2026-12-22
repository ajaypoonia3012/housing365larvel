<?php

namespace App\Crm\Accounting\Filament\Resources\CrmPayments\Pages;

use App\Crm\Accounting\Filament\Resources\CrmPayments\CrmPaymentResource;
use Filament\Resources\Pages\ListRecords;

class ListCrmPayments extends ListRecords
{
    protected static string $resource = CrmPaymentResource::class;
}
