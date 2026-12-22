<?php

namespace App\Crm\Transactions\Filament\Resources\CrmClauses\Pages;

use App\Crm\Transactions\Filament\Resources\CrmClauses\CrmClauseResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCrmClauses extends ListRecords
{
    protected static string $resource = CrmClauseResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
