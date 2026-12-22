<?php

namespace App\Crm\Contacts\Filament\Resources\RentalApplications\Pages;

use App\Crm\Contacts\Filament\Resources\RentalApplications\RentalApplicationResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditRentalApplication extends EditRecord
{
    protected static string $resource = RentalApplicationResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
