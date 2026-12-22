<?php

namespace App\Cms\Filament\Resources\DdfLeads\Pages;

use App\Cms\Filament\Resources\DdfLeads\DdfLeadResource;
use Filament\Resources\Pages\ListRecords;

class ListDdfLeads extends ListRecords
{
    protected static string $resource = DdfLeadResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
