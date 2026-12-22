<?php

namespace App\Crm\Transactions\Filament\Resources\ChecklistTemplates\Pages;

use App\Crm\Transactions\Filament\Resources\ChecklistTemplates\ChecklistTemplateResource;
use Filament\Resources\Pages\CreateRecord;

class CreateChecklistTemplate extends CreateRecord
{
    protected static string $resource = ChecklistTemplateResource::class;
}
