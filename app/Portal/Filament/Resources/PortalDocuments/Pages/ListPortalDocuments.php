<?php

namespace App\Portal\Filament\Resources\PortalDocuments\Pages;

use App\Portal\Filament\Resources\PortalDocuments\PortalDocumentResource;
use Filament\Resources\Pages\ListRecords;

class ListPortalDocuments extends ListRecords
{
    protected static string $resource = PortalDocumentResource::class;
}
