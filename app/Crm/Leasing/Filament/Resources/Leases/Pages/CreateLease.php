<?php

namespace App\Crm\Leasing\Filament\Resources\Leases\Pages;

use App\Crm\Leasing\Filament\Resources\Leases\LeaseResource;
use Filament\Resources\Pages\CreateRecord;

class CreateLease extends CreateRecord
{
    protected static string $resource = LeaseResource::class;
}
