<?php

namespace App\Portal\Filament\Resources\PortalWorkOrders\Pages;

use App\Portal\Filament\Resources\PortalWorkOrders\PortalWorkOrderResource;
use App\Crm\Leasing\Models\Lease;
use App\Crm\Leasing\Models\WorkOrder;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreatePortalWorkOrder extends CreateRecord
{
    protected static string $resource = PortalWorkOrderResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $contact = auth()->user()?->contact;

        if (! empty($data['lease_id'])) {
            $lease = Lease::findOrFail($data['lease_id']);
            $data['property_id'] = $lease->property_id;
            $data['unit_id'] = $lease->unit_id;
        }

        $data['ticket_number'] = 'WO-' . now()->format('Ym') . '-' . strtoupper(Str::random(5));
        $data['requested_by_contact_id'] = $contact?->id;
        $data['status'] = WorkOrder::STATUS_NEW;

        return $data;
    }
}
