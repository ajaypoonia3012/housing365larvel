<?php

namespace App\Crm\Transactions\Filament\Resources\CrmClauses\Pages;

use App\Crm\Transactions\Filament\Resources\CrmClauses\CrmClauseResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCrmClause extends CreateRecord
{
    protected static string $resource = CrmClauseResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();

        return $data;
    }
}
