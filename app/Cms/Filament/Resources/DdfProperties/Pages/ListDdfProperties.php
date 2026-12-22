<?php

namespace App\Cms\Filament\Resources\DdfProperties\Pages;

use App\Cms\Filament\Resources\DdfProperties\DdfPropertyResource;
use Filament\Resources\Pages\ListRecords;

class ListDdfProperties extends ListRecords
{
    protected static string $resource = DdfPropertyResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
