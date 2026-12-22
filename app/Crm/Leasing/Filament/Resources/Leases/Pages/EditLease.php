<?php

namespace App\Crm\Leasing\Filament\Resources\Leases\Pages;

use App\Crm\Leasing\Filament\Resources\Leases\LeaseResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditLease extends EditRecord
{
    protected static string $resource = LeaseResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
