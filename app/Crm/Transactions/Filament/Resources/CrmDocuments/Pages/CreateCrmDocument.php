<?php

namespace App\Crm\Transactions\Filament\Resources\CrmDocuments\Pages;

use App\Crm\Transactions\Filament\Resources\CrmDocuments\CrmDocumentResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Storage;

class CreateCrmDocument extends CreateRecord
{
    protected static string $resource = CrmDocumentResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $path = $data['file_path'];
        $data['disk'] = 'local';
        $data['uploaded_by'] = auth()->id();
        $data['original_name'] = basename($path);
        $data['file_size'] = Storage::disk('local')->exists($path) ? Storage::disk('local')->size($path) : 0;
        $data['mime_type'] = Storage::disk('local')->exists($path) ? (Storage::disk('local')->mimeType($path) ?: 'application/pdf') : 'application/pdf';

        return $data;
    }
}
