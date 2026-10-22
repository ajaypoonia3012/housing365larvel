<?php

namespace App\Filament\Resources\DdfProperties\Pages;

use App\Filament\Resources\DdfProperties\DdfPropertyResource;
use Filament\Resources\Pages\ViewRecord;

class ViewDdfProperty extends ViewRecord
{
    protected static string $resource = DdfPropertyResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
