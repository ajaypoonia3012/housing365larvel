<?php

namespace App\Crm\Transactions\Filament\Resources\CrmClauses\Pages;

use App\Crm\Transactions\Filament\Resources\CrmClauses\CrmClauseResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCrmClause extends EditRecord
{
    protected static string $resource = CrmClauseResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
