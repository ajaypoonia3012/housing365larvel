<?php

namespace App\Crm\Leasing\Filament\Resources\WorkOrders\Pages;

use App\Crm\Leasing\Filament\Resources\WorkOrders\WorkOrderResource;
use Filament\Resources\Pages\CreateRecord;

class CreateWorkOrder extends CreateRecord
{
    protected static string $resource = WorkOrderResource::class;
}
