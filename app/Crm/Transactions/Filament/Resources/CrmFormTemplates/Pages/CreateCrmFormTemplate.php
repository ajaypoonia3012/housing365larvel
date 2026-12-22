<?php

namespace App\Crm\Transactions\Filament\Resources\CrmFormTemplates\Pages;

use App\Crm\Transactions\Filament\Resources\CrmFormTemplates\CrmFormTemplateResource;
use App\Crm\Transactions\Models\CrmFormTemplate;
use Filament\Resources\Pages\CreateRecord;

class CreateCrmFormTemplate extends CreateRecord
{
    protected static string $resource = CrmFormTemplateResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (($data['source_type'] ?? null) === CrmFormTemplate::SOURCE_PDF_LIBRARY && ! empty($data['pdf_path'])) {
            $data['original_pdf_name'] = basename($data['pdf_path']);
        }

        return $data;
    }
}
