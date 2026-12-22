<?php

namespace App\Crm\Contacts\Filament\Resources\CrmTasks\Pages;

use App\Crm\Contacts\Filament\Resources\CrmTasks\CrmTaskResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCrmTask extends CreateRecord
{
    protected static string $resource = CrmTaskResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();

        return $data;
    }
}
