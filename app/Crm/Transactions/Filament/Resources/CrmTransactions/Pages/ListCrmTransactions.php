<?php

namespace App\Crm\Transactions\Filament\Resources\CrmTransactions\Pages;

use App\Crm\Transactions\Filament\Resources\CrmTransactions\CrmTransactionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCrmTransactions extends ListRecords
{
    protected static string $resource = CrmTransactionResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
