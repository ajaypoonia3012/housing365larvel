<?php

namespace App\Crm\Transactions\Filament\Resources\CrmTransactions\Pages;

use App\Crm\Transactions\Filament\Resources\CrmTransactions\CrmTransactionResource;
use App\Crm\Transactions\Services\TransactionComplianceService;
use Filament\Resources\Pages\CreateRecord;

class CreateCrmTransaction extends CreateRecord
{
    protected static string $resource = CrmTransactionResource::class;

    protected function afterCreate(): void
    {
        app(TransactionComplianceService::class)->populateChecklistFromTemplate(
            $this->record,
            actor: auth()->user()
        );
    }
}
